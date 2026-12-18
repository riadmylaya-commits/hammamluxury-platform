#!/usr/bin/env python3
"""Essai de charge en lecture : pages publiques d'une copie locale isolée. Refuse toute autre cible que 127.0.0.1."""
import argparse, json, random, statistics, sys, threading, time, urllib.error, urllib.parse, urllib.request

p = argparse.ArgumentParser()
p.add_argument('--base', default='http://127.0.0.1:8097')
p.add_argument('--spas', type=int, required=True)
p.add_argument('--users', type=int, default=10, help='visiteurs simultanés')
p.add_argument('--seconds', type=int, default=30)
a = p.parse_args()

if urllib.parse.urlparse(a.base).hostname != '127.0.0.1':
    sys.exit('Refusé : cet essai ne vise que la copie locale (127.0.0.1).')

# Parcours d'un visiteur : accueil, recherche, fiche, page de réservation (lecture seule, aucune réservation créée).
def pages():
    slug = 'charge-%04d' % random.randint(1, a.spas)
    return [('accueil', '/fr'), ('recherche', '/fr/recherche?ville=marrakech'), ('fiche', '/fr/spa/' + slug), ('reserver', '/fr/spa/%s/reserver' % slug)]

times, errors, lock, stop = {}, {}, threading.Lock(), time.time() + a.seconds

def visitor():
    while time.time() < stop:
        for name, path in pages():
            t = time.time()
            try:
                with urllib.request.urlopen(a.base + path, timeout=30) as r:
                    r.read()
                    ok = r.status == 200
            except Exception:
                ok = False
            d = (time.time() - t) * 1000
            with lock:
                times.setdefault(name, []).append(d)
                if not ok:
                    errors[name] = errors.get(name, 0) + 1

threads = [threading.Thread(target=visitor) for _ in range(a.users)]
[t.start() for t in threads]
[t.join() for t in threads]

out = {'etablissements': a.spas, 'visiteurs': a.users, 'duree_s': a.seconds, 'pages': {}}
total = 0
for name, v in times.items():
    v.sort()
    total += len(v)
    out['pages'][name] = {'requetes': len(v), 'erreurs': errors.get(name, 0), 'mediane_ms': round(statistics.median(v)),
                          'p95_ms': round(v[int(len(v) * .95) - 1]), 'max_ms': round(v[-1])}
out['requetes_par_seconde'] = round(total / a.seconds, 1)
print(json.dumps(out, ensure_ascii=False))
