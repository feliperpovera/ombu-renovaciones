# Arma el tema de WordPress en build/ombu/ (lo que se sube a wp-content/themes/ombu/).
#   python3 herramientas/fotos.py && python3 herramientas/tema.py   (npm run tema)
# Incluye: wordpress/ombu/ (PHP y editor), assets/ (CSS, JS, fuentes, marca), fotos optimizadas
# (dist/fotos/) y contenido/ como contenido inicial (se carga en la base solo la primera vez).
import json, os, shutil, subprocess, sys, time

RAIZ = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
os.chdir(RAIZ)
sys.path.insert(0, 'herramientas')
OUT = 'build/ombu'

if not os.path.exists('dist/fotos/medidas.json'):
    raise SystemExit('Falta dist/fotos/medidas.json: corre primero python3 herramientas/fotos.py')

shutil.rmtree(OUT, ignore_errors=True)
shutil.copytree('wordpress/ombu', OUT)
shutil.copytree('assets', OUT + '/assets', ignore=shutil.ignore_patterns('proyectos', 'hero-*', 'fondo-*', 'comparador-*', 'proyectos.js'))
shutil.copytree('contenido', OUT + '/contenido')
shutil.copytree('dist/fotos', OUT + '/fotos', ignore=shutil.ignore_patterns('og'))

# Iconos: los del archivo base y los extra que define el generador
from generar import ICONOS_EXTRA  # noqa: E402
with open('herramientas/iconos.svg.txt', encoding='utf-8') as f:
    iconos = f.read()
with open(OUT + '/iconos.svg.txt', 'w', encoding='utf-8') as f:
    f.write(iconos + '\n' + ICONOS_EXTRA + '\n')

# Versión del tema = fecha y commit (para que el navegador no muestre CSS y JS viejos)
try:
    commit = subprocess.check_output(['git', 'rev-parse', '--short', 'HEAD'], text=True).strip()
except Exception:
    commit = 'local'
version = time.strftime('1.%Y%m%d.%H%M') + '-' + commit
estilo = open(OUT + '/style.css', encoding='utf-8').read().replace('Version: 1.0.0', 'Version: ' + version)
open(OUT + '/style.css', 'w', encoding='utf-8').write(estilo)
print('Tema listo en', OUT, '· versión', version, '·', len(os.listdir(OUT + '/fotos')), 'archivos de fotos')
