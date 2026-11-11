"""Sube a WordPress los dos mapas de enlaces internos (11/11/2026) por la ruta REST de opciones (snippet 135), en trozos de <11 KB
porque el WAF de Hostinger corta cuerpos mayores.
  autoenlaces.json   → opción `zp_autoenlaces` = {"frase": ["/ruta/", peso]}: la usa snippet_autoenlaces.php (enlaces dentro del texto).
  enlaces_extra.json → opción `zp_enl_extra`   = {"ruta-origen": [["Etiqueta", "ruta-destino"], ...]}: la usa snippet_enlaces_secciones.php
                       (botones del bloque «También te puede interesar»).
Uso: python3 autoenlaces.py            (sube los dos)      python3 autoenlaces.py --vaciar   (deja los dos mapas vacíos: quita los enlaces)
Después de subir, vuelve a guardar un snippet cualquiera (p. ej. `python3 snip.py snippet_autoenlaces.php "ZP enlaces internos en el texto" ID`)
para que se purgue la caché HTML; si no, los cambios tardan 10 minutos en verse.
Pesos del mapa: 3 = página a un paso de la primera página en Search Console; 2 = con impresiones o con pocos enlaces internos; 1 = resto."""
import json, os, subprocess, sys
HERE = os.path.dirname(os.path.abspath(__file__))
env = dict(l.strip().split('=', 1) for l in open(os.path.join(HERE, 'wp.env')) if '=' in l)
def post(name, body):
    out = subprocess.run(['curl', '-sS', '--max-time', '60', '-u', env['P1'], '-X', 'POST', '-H', 'Content-Type: application/json; charset=utf-8',
                          env['WP'] + '/wp-json/zp/v1/option/' + name, '--data-binary', json.dumps(body, ensure_ascii=False)], capture_output=True, text=True).stdout
    try: return json.loads(out)
    except Exception: raise SystemExit('RESPUESTA NO JSON en ' + name + ': ' + out[:300])
def subir(name, data):
    post(name, {'value': {}})                # se vacía y después se van fusionando los trozos (la ruta hace array_merge)
    trozo, n = {}, 0
    for k, v in data.items():
        trozo[k] = v
        if len(json.dumps(trozo, ensure_ascii=False).encode()) > 10000: post(name, trozo); n += 1; trozo = {}
    r = post(name, trozo) if trozo else post(name, {})
    n += 1
    print(name, '→', len(r), 'entradas en', n, 'envíos (esperadas', len(data), ')')
vaciar = '--vaciar' in sys.argv
subir('zp_autoenlaces', {} if vaciar else json.load(open(os.path.join(HERE, 'autoenlaces.json'))))
subir('zp_enl_extra', {} if vaciar else json.load(open(os.path.join(HERE, 'enlaces_extra.json'))))
