"""Общие функции: грубый стемминг русского, загрузка запросов. Без зависимостей."""
import re, csv
END=sorted("иями ями ами его ого ему ому ыми ими ией иям иях ешь ете йте ует уют ать ять ить еть ются ется ый ий ой ая яя ое ее ые ие ых их ую юю ою ею ом ем ам ям ах ях ов ев ей ия ию ии ья ье ью а я о е ы и у ю ь й".split(),key=len,reverse=True)
STOP=set("в во на с со из за к ко по для от до и или а но не ли что как это где когда при под о об у же бы сколько какой какая какие какое можно ли если чтобы мне я вы".split())
STOP|=set("делают делается делать проводится происходит правильно свое своё этого нужно надо есть все после того самому самой".split())
SYN={"рехау":"rehau","века":"veka","леново":"lenovo","асус":"asus","асер":"acer","самсунг":"samsung","егов":"egov","мобайл":"mobile","каспи":"kaspi","каспий":"kaspi","пк":"компьютер","маскитная":"москитная"}
def stem(w):
    w=w.lower().replace("ё","е"); w=SYN.get(w,w)
    if re.fullmatch(r"[a-z0-9]+",w): return w
    for e in END:
        if w.endswith(e) and len(w)-len(e)>=3: return w[:-len(e)]
    return w
def toks(s): return re.findall(r"[a-zа-я0-9]+",s.lower().replace("ё","е"))
def key(q): return tuple(sorted({stem(t) for t in toks(q) if t not in STOP}))
def load(path):
    """CSV: keyword,volume[,cost,concurrency,difficulty] с заголовком, либо просто список запросов."""
    out=[]
    with open(path,encoding="utf-8-sig") as f:
        for i,r in enumerate(csv.reader(f)):
            if not r or not r[0].strip() or r[0].startswith("#"): continue
            if i==0 and r[0].lower() in("keyword","запрос"): continue
            v=int(float(r[1])) if len(r)>1 and r[1].strip() else 0
            d=r[4].strip() if len(r)>4 else ""
            out.append((r[0].strip(),v,d))
    return out
