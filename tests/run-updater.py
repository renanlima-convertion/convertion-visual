#!/usr/bin/env python3
"""Cria WordPress descartável no Playground; exige Node e wp-playground-cli instalados."""
import argparse
import json
import os
import shutil
import subprocess
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED

ROOT = Path(__file__).resolve().parents[1]

def main():
    p = argparse.ArgumentParser(description=__doc__)
    p.add_argument('--lab', type=Path, required=True)
    p.add_argument('--playground', default='wp-playground-cli')
    args = p.parse_args()
    lab = args.lab.resolve()
    if lab.is_relative_to(ROOT): raise SystemExit('Use uma pasta fora do repositório.')
    lab.mkdir(parents=True, exist_ok=True)
    out = lab / 'release'
    subprocess.run(['python3',str(ROOT/'tools/release.py'),'build','--out',str(out)], check=True)
    installed = next(out.glob('convertion-visual-*.zip'))
    shutil.copyfile(installed,lab/'installed.zip')
    with ZipFile(installed) as current, ZipFile(lab/'next.zip','w',compression=ZIP_DEFLATED) as nextzip:
        for path in current.namelist():
            data = current.read(path)
            if path.endswith('/convertion-editor-visual.php'):
                # Fixture tem versão futura e a mesma estrutura do pacote original.
                data = data.replace(b'1.0.1',b'1.0.2')
            nextzip.writestr(path,data)
    shutil.copyfile(ROOT/'tests/updater.php',lab/'updater-test.php')
    blueprint = {'steps':[{'step':'runPHP','code':"<?php require '/wordpress/wp-load.php'; define('CVX_TEST_DIR','/wordpress/cvx-lab'); require CVX_TEST_DIR.'/updater-test.php';"}]}
    (lab/'test-blueprint.json').write_text(json.dumps(blueprint))
    env = dict(os.environ)
    env['HOME'] = str(lab/'home')
    Path(env['HOME']).mkdir(exist_ok=True)
    if (lab/'result.json').exists(): (lab/'result.json').unlink()
    subprocess.run([args.playground,'run-blueprint','--mount',f'{lab}:/wordpress/cvx-lab','--define-bool','WP_HTTP_BLOCK_EXTERNAL','true','--define-bool','WP_DEBUG','true','--blueprint',str(lab/'test-blueprint.json')],env=env,check=True)
    report = json.loads((lab/'result.json').read_text())
    for test in report['tests']: print('OK' if test['ok'] else 'FALHA',test['name'])
    assert report['tests'] and all(test['ok'] for test in report['tests'])
    print(f"{len(report['tests'])} cenários; WordPress {report['wp']}; PHP {report['php']}; sodium nativo: {report['native_sodium']}")

if __name__=='__main__': main()
