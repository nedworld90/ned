#!/usr/bin/env python3
"""Склейка словоформ и перестановок: частота группы = максимум, а не сумма.
python3 dedupe.py запросы.csv [--minus слово,слово] > чистые.csv"""
import sys,os; sys.path.insert(0,os.path.dirname(os.path.abspath(__file__)))
from common import *
a=sys.argv[1:]; minus=[]
if "--minus" in a: i=a.index("--minus"); minus=[m.strip().lower() for m in a[i+1].split(",")]; a=a[:i]
rows=[r for p in a for r in load(p)]; G={}; cut=0; kept=0
for q,v,d in rows:
    if any(re.search(r"(^|\s)"+re.escape(m),q.lower()) for m in minus): cut+=1; continue
    kept+=v; G.setdefault(key(q),[]).append((q,v,d))
R=sorted(((max(g,key=lambda x:x[1]),len(g)) for g in G.values()),key=lambda x:-x[0][1])
print("keyword,volume,forms,,difficulty")
for (q,v,d),n in R: print(f"{q},{v},{n},,{d}")
print(f"# было {len(rows)}, минус-слова убрали {cut}, стало {len(R)} групп; сумма частот после минус-слов {kept} -> {sum(x[0][1] for x in R)}",file=sys.stderr)
