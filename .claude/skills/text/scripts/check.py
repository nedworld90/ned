#!/usr/bin/env python3
"""Проверка ТЗ или текста.
python3 check.py файл.md --q запросы.csv [--facts ТЗ.md] [--geo алматы,астана] [--main "главный запрос"]
Запрос закрыт, если все его значимые слова (кроме гео) стоят в ОДНОМ разделе, а не разбросаны по странице.
Слова общей темы (есть в 60%+ запросов) достаточно встретить на странице."""
import sys,os; sys.path.insert(0,os.path.dirname(os.path.abspath(__file__)))
from common import *
import statistics as st
A=sys.argv[1:]
def opt(n,d=None): return A[A.index(n)+1] if n in A else d
raw=open(A[0],encoding="utf-8").read()
raw=re.sub(r"(?s)^---\n.*?\n---\n","",raw); raw=re.sub(r"(?s)```.*?```|<script.*?</script>|<!--.*?-->","",raw)
geo={stem(g) for g in (opt("--geo","") or "").split(",") if g}
secs=re.split(r"(?m)^#{1,3} ",raw); S=[{stem(t) for t in toks(s)} for s in secs]
def same(a,b): return a==b or (min(len(a),len(b))>=4 and (a.startswith(b) or b.startswith(a)))
ALL=set().union(*S)
def has(x,s): return any(same(x,y) for y in s)
theme=set()
def closed(k):
    # слова темы (в 60%+ запросов) достаточно найти на странице, уточняющие должны стоять в одном разделе
    if not all(has(x,ALL) for x in k if x in theme): return False
    r=[x for x in k if x not in theme]
    return any(all(has(x,s) for x in r) for s in S)
print("ФАЙЛ",os.path.basename(A[0]))
if opt("--q"):
    Q=load(opt("--q")); ks=[key(q) for q,_,_ in Q]; cnt={}
    for k in ks:
        for x in k: cnt[x]=cnt.get(x,0)+1
    theme={x for x,n in cnt.items() if n>=0.6*len(ks) and x not in geo}
    ok=0; w=0; tot=0; miss=[]
    for q,v,_ in Q:
        k=[x for x in key(q) if x not in geo]; v=max(v,1); tot+=v
        if closed(k): ok+=1; w+=v
        else: miss.append(f"{q} ({v})")
    print(f"охват запросов: {ok}/{len(Q)} = {ok/len(Q):.0%}; по частоте {w/tot:.0%}")
    if miss: print("  не закрыты:", "; ".join(miss[:15]), "…" if len(miss)>15 else "")
prose="\n".join(l for l in raw.splitlines() if l.strip() and not re.match(r"\s*(#|\||[-*] \[|\[Image|\[Фото)",l))
prose=re.sub(r"\[([^\]]+)\]\([^)]+\)",r"\1",prose); prose=re.sub(r"(?m)^\s*([-*]|\d+\.)\s+","",prose)
sent=[s for s in re.split(r"(?<=[.!?…])\s+|\n",prose) if len(toks(s))>1]; L=[len(toks(s)) for s in sent]
W=[t for t in toks(prose) if re.search("[а-я]",t)]; syl=sum(max(1,len(re.findall("[аеиоуыэюя]",t))) for t in W)
if L and W:
    asl=sum(L)/len(L); fl=206.835-1.3*asl-60.1*syl/len(W)
    run=m=1
    for a,b in zip(L,L[1:]): run=run+1 if abs(a-b)<=1 else 1; m=max(m,run)
    print(f"слов в прозе {len(W)}; средняя фраза {asl:.1f} слов, разброс {st.pstdev(L):.1f}; длиннее 20 слов {sum(x>20 for x in L)/len(L):.0%}; Флеш (рус.) {fl:.0f}; ровных фраз подряд {m}")
low=raw.lower()
WEAK=r"\b(явля\w+|осуществля\w+|позволя\w+|представля\w+ собой|обеспечива\w+|производит(?:ся|ь)?|данн(?:ый|ая|ое|ого|ой))\b"
WATER=r"(в современном мире|на сегодняшний день|не секрет|широкий спектр|высококвалифицирован\w+|индивидуальн\w+ подход|доступн\w+ цен\w+|в кратчайшие сроки|любой сложности|важно отметить|стоит отметить|многие задаются|команда профессионалов|оптимальн\w+ решени\w+|не просто \w+, а|в этой статье|подводя итог|таким образом)"
for n,p in(("слабые глаголы и канцелярит",WEAK),("вода и штампы",WATER)):
    h=[x if isinstance(x,str) else x[0] for x in re.findall(p,low)]; print(f"{n}: {len(h)}",sorted(set(h))[:8] if h else "")
if opt("--main"):
    k=[x for x in key(opt("--main")) if x not in geo]; n=sum(all(any(same(x,stem(t)) for t in toks(s)) for x in k) for s in re.split(r"(?<=[.!?…])\s+|\n",raw))
    print(f"главный запрос: предложений с ним {n}; на 100 слов {100*n/max(1,len(toks(raw))):.1f}")
print("всего слов с заголовками и таблицами:",len(re.findall(r"[A-Za-zА-Яа-яЁё]{2,}",raw)))
print("пометок [НУЖЕН ФАКТ]:",len(re.findall(r"\[НУЖ",raw)),"| таблиц:",len(re.findall(r"(?m)^\|[\s:|-]+\|$",raw)),"| H2:",len(re.findall(r"(?m)^## ",raw)))
if opt("--facts"):
    num=lambda t:{re.sub(r"[\s\u00a0\u202f]","",x).replace(",",".").rstrip(".") for x in re.findall(r"\d[\d\s\u00a0\u202f]*(?:[.,]\d+)?",t)}
    body="\n".join(l for l in raw.splitlines()); body=re.sub(r"(?m)^\s*\d+\.\s","",body)
    bad=sorted(x for x in num(body)-num(open(opt("--facts"),encoding="utf-8").read()) if x)
    print("числа, которых НЕТ в ТЗ:",bad or "нет")
