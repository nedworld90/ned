#!/usr/bin/env python3
"""Пересечение топ-10 двух запросов: одна страница или разные.
python3 overlap.py топ1.csv топ2.csv   (строки position,domain,url)"""
import sys,csv
def top(p):
    r=[x for x in csv.reader(open(p,encoding="utf-8-sig")) if len(x)>=3 and x[0].isdigit() and int(x[0])<=10]
    return {x[2].split("?")[0].rstrip("/") for x in r},{x[1] for x in r}
(u1,d1),(u2,d2)=top(sys.argv[1]),top(sys.argv[2]); n=len(u1&u2)
print(f"общих URL {n}/10, общих доменов {len(d1&d2)}/10 ->","ОДНА страница" if n>=4 else "СПОРНО: решает тип страницы" if n>=2 else "РАЗНЫЕ страницы")
