"""Run the installer in a disposable directory without a database."""
import os
from pathlib import Path
import shutil
import subprocess
import tempfile

root = Path(__file__).resolve().parents[1]
with tempfile.TemporaryDirectory() as tmp:
    stage = Path(tmp)
    (stage / "config").mkdir()
    for name in ("installer.php", "config/config.php"):
        shutil.copy(root / name, stage / name)
    for method, expected in [
        ("GET", 'name="token"'),
        ("POST", "Invalid installation session"),
        ("GET", "Installation is locked"),
    ]:
        if "locked" in expected:
            (stage / ".installed").touch()
        response = subprocess.run(
            [os.environ.get("PHP_BINARY", "php"), "-n", "-d", "session.save_path=" + tmp,
             "-r", f'$_SERVER["REQUEST_METHOD"]="{method}";require "installer.php";'],
            cwd=stage, check=True, stdout=subprocess.PIPE, encoding="utf8",
        )
        if expected not in response.stdout or (stage / "config/env.php").exists():
            raise AssertionError(expected)
print("Installer form, invalid session and installation lock passed")
