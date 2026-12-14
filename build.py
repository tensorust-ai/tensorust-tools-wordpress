"""Build dist/tensorust-tools.zip from the files not listed in .distignore."""
import os, zipfile, fnmatch
root = os.path.dirname(os.path.abspath(__file__))
ignore = [l.strip() for l in open(os.path.join(root, ".distignore")) if l.strip()]
os.makedirs(os.path.join(root, "dist"), exist_ok=True)
out = os.path.join(root, "dist", "tensorust-tools.zip")
with zipfile.ZipFile(out, "w", zipfile.ZIP_DEFLATED) as z:
    for d, dirs, files in os.walk(root):
        rel = os.path.relpath(d, root).replace("\\", "/")
        dirs[:] = [x for x in dirs if not any(fnmatch.fnmatch((x if rel == "." else rel + "/" + x), p) for p in ignore)]
        for f in files:
            r = f if rel == "." else rel + "/" + f
            if any(fnmatch.fnmatch(r, p) for p in ignore):
                continue
            z.write(os.path.join(d, f), "tensorust-tools/" + r)
print(out)
