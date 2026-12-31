#!/usr/bin/env python3
"""Empacota e assina versões do Convertion Visual. Executar LOCALMENTE como mantenedor."""
import argparse
import base64
import hashlib
import json
import re
import subprocess
import tempfile
from pathlib import Path
from zipfile import ZIP_DEFLATED, ZipFile

ROOT = Path(__file__).resolve().parents[1]
FOLDER = 'convertion-editor-visual'
REPOSITORY = 'renanlima-convertion/convertion-visual'
VERSION_PATTERN = r'(?:0|[1-9]\d{0,8})\.(?:0|[1-9]\d{0,8})\.(?:0|[1-9]\d{0,8})'
# Inclusão deliberada: o papel de ferramenta/teste não é execução no servidor.
RUNTIME = (
    'convertion-editor-visual.php', 'admin.php', 'native.php', 'projects.php',
    'render.php', 'seo.php', 'updater.php', 'admin.css', 'editor.js',
    'popup.js', 'public.css', 'LICENSE', 'README.md', 'Contrato.md',
    'Projetos.md', 'docs/atualizacoes.md', 'docs/referencia.md', 'CHANGELOG.md',
    'CONTRIBUTING.md', 'SECURITY.md',
)

def fail(message):
    raise SystemExit(message)

def headers(content):
    return dict(re.findall(r'^\s*\*\s*(Version|Requires at least|Requires PHP):\s*(\S+)\s*$', content, re.M))

def package_name(version):
    return f'convertion-visual-{version}.zip'

def source_version():
    info = headers((ROOT / 'convertion-editor-visual.php').read_text(encoding='utf-8'))
    version = info.get('Version', '')
    if not re.fullmatch(VERSION_PATTERN, version):
        fail('Versão inválida no cabeçalho PHP (esperado x.y.z).')
    return version

def build(out):
    out.mkdir(parents=True, exist_ok=True)
    zip_path = out / package_name(source_version())
    if zip_path.exists():
        fail(f'Arquivo já existe: {zip_path}. Use outra pasta de saída; nunca remonte uma release publicada.')
    with ZipFile(zip_path, 'x', compression=ZIP_DEFLATED) as z:
        for rel in RUNTIME:
            file = ROOT / rel
            if not file.is_file() or file.is_symlink():
                fail(f'Arquivo necessário ausente ou incorreto: {rel}')
            z.write(file, f'{FOLDER}/{rel}')
    print(zip_path)
    return zip_path

def validate_zip(zip_path):
    with ZipFile(zip_path, 'r') as z:
        expected = {f'{FOLDER}/{rel}' for rel in RUNTIME}
        entries = z.namelist()
        if len(entries) != len(expected) or set(entries) != expected or z.testzip():
            fail('ZIP contém estrutura incorreta, duplicatas ou arquivos fora da lista de release.')
        info = headers(z.read(f'{FOLDER}/convertion-editor-visual.php').decode('utf-8'))
    version = info.get('Version', '')
    if not re.fullmatch(VERSION_PATTERN, version) or zip_path.name != package_name(version) or version != source_version():
        fail('O nome, cabeçalho e fonte do ZIP devem corresponder à mesma versão estável.')
    for name in ('Requires at least','Requires PHP'):
        v = info.get(name, '')
        if not re.fullmatch(r'(?:0|[1-9]\d{0,8})\.(?:0|[1-9]\d{0,8})(?:\.(?:0|[1-9]\d{0,8}))?', v):
            fail(f'Metadado de compatibilidade inválido: {name}')
    return info

def ensure_external_key(path):
    path = path.expanduser().resolve(strict=True)
    if path.is_relative_to(ROOT):
        fail('A chave privada deve estar fora do checkout; NUNCA coloque segredos no repositório.')
    if not path.is_file():
        fail('Chave deve ser um arquivo local.')
    return path

def public_key(key):
    # A senha do PEM cifrado é lida pelo OpenSSL diretamente do terminal (não da linha de comando).
    der = subprocess.check_output(['openssl','pkey','-in',str(key),'-pubout','-outform','DER'])
    prefix = bytes.fromhex('302a300506032b6570032100')  # SPKI fixo para Ed25519.
    if not der.startswith(prefix) or len(der) != len(prefix) + 32:
        fail('A chave selecionada não é Ed25519.')
    return der[-32:]

def sign(zip_path, key, out):
    info = validate_zip(zip_path)
    version = info['Version']
    if zip_path.stat().st_size > 32 * 1024 * 1024:
        fail('ZIP excede limite do atualizador.')
    manifest = {
        'schema': 1,
        'repository': REPOSITORY,
        'version': version,
        'requires_wp': info['Requires at least'],
        'requires_php': info['Requires PHP'],
        'package': f'https://github.com/{REPOSITORY}/releases/download/v{version}/{zip_path.name}',
        'sha256': hashlib.sha256(zip_path.read_bytes()).hexdigest(),
    }
    raw = (json.dumps(manifest, ensure_ascii=False, separators=(',', ':')) + '\n').encode('utf-8')
    # Valida que o arquivo chave é Ed25519 antes de assinar. Nenhum segredo é impresso.
    pub = public_key(key)
    out.mkdir(parents=True, exist_ok=True)
    final_paths = [out / 'update.json', out / 'update.sig']
    if any(p.exists() for p in final_paths):
        fail('Já existem metadados neste diretório. Use uma pasta nova.')
    with tempfile.TemporaryDirectory() as temp:
        temp = Path(temp)
        (temp / 'update.json').write_bytes(raw)
        sig = subprocess.check_output(['openssl','pkeyutl','-sign','-rawin','-inkey',str(key),'-in',str(temp/'update.json')])
        if len(sig) != 64: fail('Assinatura Ed25519 inválida.')
        (temp / 'signature.bin').write_bytes(sig)
        (temp / 'pub.der').write_bytes(bytes.fromhex('302a300506032b6570032100') + pub)
        subprocess.run(['openssl','pkeyutl','-verify','-rawin','-pubin','-keyform','DER','-inkey',str(temp/'pub.der'),'-in',str(temp/'update.json'),'-sigfile',str(temp/'signature.bin')],check=True)
        with final_paths[0].open('xb') as f: f.write(raw)
        with final_paths[1].open('xb') as f: f.write(base64.b64encode(sig) + b'\n')
    print('Assinatura verificada. Anexe os TRÊS arquivos à release v' + version)
    print(zip_path, *final_paths, sep='\n')

def main():
    parser = argparse.ArgumentParser(description=__doc__)
    sub = parser.add_subparsers(dest='command', required=True)
    b = sub.add_parser('build'); b.add_argument('--out',type=Path,required=True)
    k = sub.add_parser('public-key'); k.add_argument('--key',type=Path,required=True)
    s = sub.add_parser('sign'); s.add_argument('--zip',type=Path,required=True)
    s.add_argument('--key',type=Path,required=True); s.add_argument('--out',type=Path,required=True)
    args = parser.parse_args()
    if args.command == 'build': build(args.out.resolve())
    elif args.command == 'public-key':
        print(base64.b64encode(public_key(ensure_external_key(args.key))).decode('ascii'))
    else: sign(args.zip.resolve(strict=True), ensure_external_key(args.key), args.out.resolve())

if __name__ == '__main__': main()
