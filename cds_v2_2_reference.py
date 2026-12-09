# ===== ref.py =====
# Reference implementation of CDS rules v2.2 (used to compute spec test scenarios)
CFG = {
 "spec_chips": ["perih","heartburn","regurgitasi","cepat_kenyang"],
 "nonspec_chips": ["mual","kembung"],
 "trigger_foods": ["Pedas","Asam","High-Caffeine","Alkohol"],
 "trigger_flags": ["porsi_besar","rebahan","merokok","nsaid"],
 "long_duration": ["1-3 bulan",">3 bulan"],
 "urgent": ["RF-01","RF-02","RF-06","RF-07"],
 "soon": ["RF-03","RF-04","RF-05","RF-08"],
}
ORDER = {"NORMAL":0,"PERHATIAN_MANDIRI":1,"PERLU_PERHATIAN":2}
INV = {v:k for k,v in ORDER.items()}

def day(**kw):
    d = dict(sleep=7.5, meal=3, foods=["Netral"], late=3, stress=2, fresh=4,
             chips=["tidak_ada"], sev=None, flags=[], red=[], duration=None,
             acute=[], )
    d.update(kw); return d

def m_score(d, prof):
    spec = any(c in CFG["spec_chips"] for c in d["chips"])
    nons = any(c in CFG["nonspec_chips"] for c in d["chips"])
    sev = d["sev"] if d["sev"] is not None else 3
    if "puasa" in d["flags"]: m1 = 0
    else:
        f = d["meal"]; m1 = 3 if f<=1 else 2 if f==2 else 0
        if "sarapan_terlewat" in d["flags"]: m1 = max(m1,1)
    trig = any(x in CFG["trigger_foods"] for x in d["foods"]) or any(x in CFG["trigger_flags"] for x in d["flags"])
    m2 = 1 if (spec and trig) else 0
    m3 = 2 if (d["late"] is not None and d["late"]<2) else 0
    m4 = 1 if d["stress"]>=3 else 0
    m5 = max((1 if sev<=2 else 2) if spec else 0, 1 if nons else 0)
    base = m1+m2+m3+m4+m5
    boost = 0
    if base>=1:
        boost = min(2, (prof.get("p1")=="ya")+(prof.get("p2")=="rutin")+(prof.get("p3")=="rutin")
                       +(prof.get("p5")=="ya")+(prof.get("p6")=="rutin")+(prof.get("p7")=="rutin"))
    return base+boost, base, spec, dict(m1=m1,m2=m2,m3=m3,m4=m4,m5=m5,m6=boost)

def f_score(hist):
    d = hist[-1]
    s = d["sleep"]
    f1 = 3 if s<4.5 else 2 if s<6 else 1 if s<7 else 0
    streak = 0
    for x in reversed(hist):
        if x is not None and x["sleep"]<6: streak += 1
        else: break
    low7 = sum(1 for x in hist[-7:] if x is not None and x["sleep"]<6)
    if streak>=3: f2=2
    elif streak==2: f2=1
    elif streak<2 and low7>=3: f2=1
    else: f2=0
    f3 = 1 if d["stress"]>=4 else 0
    sub_fresh = d["fresh"]<=2
    sub_chip = any(c in ("lelah","konsentrasi") for c in d["chips"])
    f4 = 2 if (sub_fresh and sub_chip) else 1 if (sub_fresh or sub_chip) else 0
    return f1+f2+f3+f4, streak, f4

def lvl(s, lo, hi):  # lo: min score for MANDIRI, hi: min score for PERLU
    return "PERLU_PERHATIAN" if s>=hi else "PERHATIAN_MANDIRI" if s>=lo else "NORMAL"

def evaluate(hist, prof=None, weekly=None):
    prof = prof or {}
    d = hist[-1]; rules=[]; reasons=[]
    # safety
    red = d["red"]
    safety = None
    if red:
        urg = "URGENT" if any(r in CFG["urgent"] for r in red) else "SEGERA"
        safety = dict(urgency=urg, red_flags=red)
    # fatigue
    F, streak, f4 = f_score(hist)
    fl = lvl(F,2,4)
    if fl=="PERLU_PERHATIAN":
        evid = f4>0 or streak>=4 or (streak>=3 and d["sleep"]<4.5)
        if not evid: fl="PERHATIAN_MANDIRI"; rules.append("F-CAP")
        else: rules.append("F-02")
    elif fl=="PERHATIAN_MANDIRI": rules.append("F-01")
    # gastric
    window = [x for x in hist[-5:]]
    filled = [x for x in window if x is not None]
    scores = [m_score(x,prof)[0] for x in filled]
    M, base, spec_today, parts = m_score(d, prof)
    hits = sum(1 for s in scores if s>=5)
    compl5 = sum(1 for x in filled if any(c in CFG["spec_chips"] for c in x["chips"]))
    ml = lvl(M,3,5)
    if ml=="PERLU_PERHATIAN":
        if spec_today or (hits>=3 and len(filled)>=3): rules.append("M-02")
        else: ml="PERHATIAN_MANDIRI"; rules.append("M-CAP")
    elif ml=="PERHATIAN_MANDIRI": rules.append("M-01")
    if spec_today and ORDER[ml]<1: ml="PERHATIAN_MANDIRI"; rules.append("M-K1")
    if compl5>=2 and M>=3 and ml!="PERLU_PERHATIAN": ml="PERLU_PERHATIAN"; rules.append("M-K2")
    if compl5>=3 and ml!="PERLU_PERHATIAN": ml="PERLU_PERHATIAN"; rules.append("M-K3")
    if hits>=3 and len(filled)>=3 and ml!="PERLU_PERHATIAN": ml="PERLU_PERHATIAN"; rules.append("M-P")
    if spec_today and d["duration"] in CFG["long_duration"] and ml!="PERLU_PERHATIAN":
        ml="PERLU_PERHATIAN"; rules.append("M-D")
    # weekly
    wl="NORMAL"; counseling=False
    if weekly:
        c7 = sum(1 for x in hist[-7:] if x is not None and any(c in CFG["spec_chips"] for c in x["chips"]))
        if c7>=2 and weekly["interf"] in ("1-2",">=3"): wl="PERLU_PERHATIAN"; rules.append("M-W1")
        elif weekly["otc"]=="rutin" and weekly.get("improved")!="ya" and c7>=1: wl="PERLU_PERHATIAN"; rules.append("M-W2")
        elif weekly["otc"]=="rutin": wl="PERHATIAN_MANDIRI"; rules.append("M-W3")
        if weekly.get("phq2",0)>=3 or weekly.get("gad2",0)>=3: counseling=True
    acute = ("gejala_baru" in d["acute"]) and any(a in d["acute"] for a in ("kontak_sakit","tempat_baru")) \
            and any(c in CFG["spec_chips"]+CFG["nonspec_chips"] for c in d["chips"])
    gl = INV[max(ORDER[ml],ORDER[wl])]
    final = INV[max(ORDER[fl],ORDER[gl])]
    if safety: final="PERLU_PERHATIAN"
    return dict(F=F,fatigue=fl,M=M,gastric=gl,final=final,rules=rules,safety=safety,
                acute=acute,counseling=counseling,M_parts=parts)

# ---- alert policy (state machine) ----
def new_state(): return dict(active=False, below=0, last_score=None, snooze_until=-1, dismissals=0)

def policy_step(states, t, results, ticket_active=False, ticket_closed_day=None, dismiss=set()):
    """states: dict type->state; results: evaluate() output; t: day index. Returns directive."""
    modal=[]; banner=[]
    for typ,lv,sc in (("FATIGUE",results["fatigue"],results["F"]),("GASTRIC",results["gastric"],results["M"])):
        st = states[typ]
        in_consult = ticket_active or (ticket_closed_day is not None and 0<=t-ticket_closed_day<=7)
        if lv=="PERLU_PERHATIAN":
            st["below"]=0
            if in_consult:
                st["active"]=True; st["last_score"]=sc if st["last_score"] is None else st["last_score"]; continue
            if not st["active"]:
                st["active"]=True
                if t<=st["snooze_until"] and (st["last_score"] is None or sc<st["last_score"]+2):
                    banner.append(typ)
                else:
                    modal.append(typ); st["last_score"]=sc
            else:
                if st["last_score"] is not None and sc>=st["last_score"]+2:
                    modal.append(typ); st["last_score"]=sc
                else: banner.append(typ)
        else:
            if st["active"]:
                st["below"]+=1
                if st["below"]>=3:
                    st["active"]=False; st["dismissals"]=0; st["last_score"]=None
    for typ in modal:
        if typ in dismiss:
            st=states[typ]; st["dismissals"]+=1
            st["snooze_until"]= t + (7 if st["dismissals"]>=2 else 3)
    return dict(modal=modal, banner=banner)


# ===== scen.py =====
N = day
def run(hist, prof=None, weekly=None):
    r = evaluate(hist, prof, weekly); return r
def H(prev, today): return prev+[today]
nd = lambda n: [N() for _ in range(n)]
rows=[]
def add(i, desc, r, exp=None):
    rows.append((i,desc,r["F"],r["M"],r["final"],",".join(r["rules"]),r["safety"]["urgency"] if r["safety"] else "-", r["acute"], r["counseling"]))
S=[]
# 1
add("1","Semua hari normal", run(nd(7)))
# 2
add("2","Hari ini tidur 5,5 jam, segar 3", run(H(nd(6),N(sleep=5.5,fresh=3))))
# 3 (3 hari 5 jam, stres 3, segar 3)
add("3","Tidur 5 jam 3 hari terakhir, stres 3, segar 3", run(nd(4)+[N(sleep=5,stress=3,fresh=3) for _ in range(3)]))
# 3b streak 4
add("3b","Tidur 5 jam 4 hari beruntun, stres 3, segar 3", run(nd(3)+[N(sleep=5,stress=3,fresh=3) for _ in range(4)]))
# 4
add("4","Tidur 6,5 jam, stres 4, segar 2, chip lelah", run(H(nd(6),N(sleep=6.5,stress=4,fresh=2,chips=["lelah"]))))
# 5
add("5","Chip perih (keparahan 3), makan 3x Netral", run(H(nd(6),N(chips=["perih"],sev=3))))
# 6
add("6","Perih (3), makan 2x Pedas, makan malam 3 jam sebelum tidur", run(H(nd(6),N(chips=["perih"],sev=3,meal=2,foods=["Pedas"]))))
# 7
hist=nd(7); 
for i in (4,5,6): hist[i]=N(chips=["perih"],sev=2)
hist[6]=N(chips=["perih"],sev=2)
add("7","Perih (2) pada 3 dari 5 hari terakhir, hari ini makan 3x Netral", run(hist))
# 8
sl=[4,8,4,8,4,8,5]
add("8","Tidur 4,8,4,8,4,8,5; stres 3, segar 3", run([N(sleep=s, stress=3 if i==6 else 2, fresh=3 if i==6 else 4) for i,s in enumerate(sl)]))
# 9a/9b/10
add("9a","Makan 2x Netral, tanpa keluhan, tanpa profil berisiko", run(H(nd(6),N(meal=2))))
add("9b","9a dengan P1=Ya dan P3=Rutin", run(H(nd(6),N(meal=2)),dict(p1="ya",p3="rutin")))
add("10","Semua normal, P1=Ya dan P3=Rutin", run(nd(7),dict(p1="ya",p3="rutin")))
# 11
add("11","Tidur 4, makan 2x Pedas, malam 1 jam, stres 4, segar 1, lelah+perih(3) 5 hari",
    run(nd(2)+[N(sleep=4,meal=2,foods=["Pedas"],late=1,stress=4,fresh=1,chips=["lelah","perih"],sev=3) for _ in range(5)]))
# NEW
add("14","2x makan, Pedas+High-Caffeine, stres 3, tanpa keluhan", run(H(nd(6),N(meal=2,foods=["Pedas","High-Caffeine"],stress=3))))
add("15","Kasus 14 + perih keparahan 2", run(H(nd(6),N(meal=2,foods=["Pedas","High-Caffeine"],stress=3,chips=["perih"],sev=2))))
add("15b","Kasus 14 + perih keparahan 4", run(H(nd(6),N(meal=2,foods=["Pedas","High-Caffeine"],stress=3,chips=["perih"],sev=4))))
add("16","Kasus 14 + chip mual (nonspesifik)", run(H(nd(6),N(meal=2,foods=["Pedas","High-Caffeine"],stress=3,chips=["mual"]))))
bad=lambda: N(meal=2,late=1,stress=3)
add("17a","Skor 5 tanpa keluhan, hanya 2 dari 5 hari", run(nd(3)+[bad(),bad()]))
add("17b","Skor 5 tanpa keluhan, 3 dari 5 hari", run(nd(2)+[bad(),bad(),bad()][:1]+[N(),bad(),bad()][1:] if False else nd(2)+[bad(),N(),bad(),bad()]))
add("18","Berpuasa, makan 2x Netral, malam 3 jam", run(H(nd(6),N(meal=2,flags=["puasa"]))))
add("19","Sarapan terlewat, makan 3x", run(H(nd(6),N(flags=["sarapan_terlewat"]))))
add("20","Perih + BAB hitam/berdarah (RF-01)", run(H(nd(6),N(chips=["perih"],sev=2,red=["RF-01"]))))
add("21","Heartburn + muntah berulang (RF-04)", run(H(nd(6),N(chips=["heartburn"],sev=2,red=["RF-04"]))))
add("22","Heartburn keparahan 2, durasi 1-3 bulan, makan 3x Netral", run(H(nd(6),N(chips=["heartburn"],sev=2,duration="1-3 bulan"))))
add("23","Check-in mingguan: perih 2 hari/minggu, mengganggu 1-2 hari, hari ini normal",
    run(nd(4)+[N(chips=["perih"],sev=2),N(),N(chips=["perih"],sev=2)], weekly=dict(interf="1-2",otc="tidak")))
add("24","Perih (3), 2x makan, Pedas, gejala baru + kontak sakit", run(H(nd(6),N(chips=["perih"],sev=3,meal=2,foods=["Pedas"],acute=["gejala_baru","kontak_sakit"]))))
add("25","Check-in mingguan: PHQ-2 = 4, hari lain normal", run(nd(7), weekly=dict(interf="0",otc="tidak",phq2=4,gad2=1)))
add("26","Obat bebas rutin, keluhan belum membaik, 1 hari perih (2) dalam 7 hari",
    run(nd(6)+[N(chips=["perih"],sev=2)], weekly=dict(interf="0",otc="rutin",improved="belum")))
add("27","Merokok + NSAID hari ini, makan 3x, tanpa keluhan", run(H(nd(6),N(flags=["merokok","nsaid"]))))
add("28","Perih(3) + NSAID hari ini, makan 3x Netral", run(H(nd(6),N(chips=["perih"],sev=3,flags=["nsaid"]))))
add("29","Perih(3) + rebahan, makan 3x, P3=Rutin, P5=Ya (cap +2)", run(H(nd(6),N(chips=["perih"],sev=3,flags=["rebahan"])),dict(p3="rutin",p5="ya",p2="rutin")))
add("30","Maks: perih(5), makan 1x, Pedas, malam 1 jam, stres 5, profil lengkap", run(H(nd(6),N(chips=["perih"],sev=5,meal=1,foods=["Pedas"],late=1,stress=5)),dict(p1="ya",p2="rutin",p3="rutin")))
for r in rows: print(r)


# ===== pol.py =====
def seq(levels, **kw):
    """levels: list of (F_level,F_score,M_level,M_score) per day; returns per-day directive"""
    st={"FATIGUE":new_state(),"GASTRIC":new_state()}
    out=[]
    for t,(fl,fs,ml,ms) in enumerate(levels, start=1):
        res=dict(fatigue=fl,F=fs,gastric=ml,M=ms)
        dis = kw.get("dismiss",{}).get(t,set())
        d=policy_step(st,t,res,ticket_active=kw.get("ticket",lambda t:False)(t),
                      ticket_closed_day=kw.get("closed"),dismiss=dis)
        out.append((t,d["modal"],d["banner"]))
    return out
P="PERLU_PERHATIAN";M="PERHATIAN_MANDIRI";N="NORMAL"
def show(name,o): print(name); [print("  hari",t,"modal=",m,"banner=",b) for t,m,b in o]
show("P1 kronis F skor 4 selama 6 hari",seq([(P,4,N,0)]*6))
show("P2 eskalasi: 4,4,6",seq([(P,4,N,0),(P,4,N,0),(P,6,N,0)]))
show("P3 ditolak lalu pulih lalu muncul lagi",seq([(P,4,N,0),(M,3,N,0),(M,3,N,0),(M,2,N,0),(P,4,N,0)],dismiss={1:{"FATIGUE"}}))
show("P3b dua kali ditolak, pulih, muncul 1 hari kemudian",seq([(P,4,N,0),(P,4,N,0),(P,6,N,0),(M,3,N,0),(M,3,N,0),(M,3,N,0),(P,4,N,0)],dismiss={1:{"FATIGUE"},3:{"FATIGUE"}}))
show("P4 F dan M sama hari",seq([(P,4,P,5)]))
show("P5 modal hari 1; tiket aktif mulai hari 2",seq([(P,4,N,0)]*1+[(P,4,N,0),(P,5,N,0)],ticket=lambda t:t>=2))
show("P6 edit hari ini: evaluasi ulang skor sama, lalu skor +2",seq([(P,4,N,0),(P,4,N,0),(P,6,N,0)]))
show("P7 pulih 3 hari lalu kambuh (tanpa ditolak)",seq([(P,4,N,0),(M,3,N,0),(M,3,N,0),(N,1,N,0),(P,4,N,0)]))
show("P8 turun 2 hari lalu naik lagi (belum pulih)",seq([(P,4,N,0),(M,3,N,0),(M,3,N,0),(P,4,N,0)]))
show("P9 tiket ditutup hari 3; alert kembali hari 6 dan 11",seq([(P,4,N,0),(P,4,N,0),(P,4,N,0),(N,0,N,0),(N,0,N,0),(P,4,N,0),(N,0,N,0),(N,0,N,0),(N,0,N,0),(N,0,N,0),(P,4,N,0),(P,4,N,0)],ticket=lambda t:t in (2,3),closed=3))
