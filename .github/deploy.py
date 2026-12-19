"""Uploads dir/ to InfinityFree and checks that every file really arrived.

For each file it compares the size on the server with the size here, sends it again if
they differ, and reconnects if the server hangs up. It never touches config.local.php
or photos uploaded on the live site.
"""
import ftplib, hashlib, io, json, os, posixpath, sys, time

HOST = os.environ.get("FTP_HOST", "ftpupload.net"); PORT = int(os.environ.get("FTP_PORT", "21"))
USER = os.environ["FTP_USERNAME"]; PASS = os.environ["FTP_PASSWORD"]
ROOT = os.environ.get("FTP_DIR", "/pyneaple.com/htdocs"); LOCAL = os.environ.get("LOCAL_DIR", "dir")
WAIT = float(os.environ.get("FTP_WAIT", "5"))
STATE = ".pyne-deploy.json"; OLD_STATE = ".ftp-deploy-sync-state.json"; TRIES = 6
NET = ftplib.all_errors + (EOFError, OSError)


def protected(p):
    return p == "config.local.php" or (p.startswith("uploads/") and p != "uploads/.htaccess")


class Server:
    ftp = None

    def __init__(self):
        self.made = set()

    def connect(self):
        self.close()
        for n in range(TRIES):
            try:
                f = ftplib.FTP()
                f.connect(HOST, PORT, timeout=60)
                f.login(USER, PASS)
                f.voidcmd("TYPE I")
                self.ftp = f
                return
            except ftplib.error_perm as e:
                if str(e).startswith("530"):
                    sys.exit("InfinityFree refused the login. Update the FTP_PASSWORD secret on GitHub. (" + str(e) + ")")
                err = e
            except NET as e:
                err = e
            print(f"  connection failed ({err}), trying again")
            time.sleep(WAIT * (n + 1))
        sys.exit("Couldn't connect to InfinityFree. Run this job again later.")

    def close(self):
        try:
            if self.ftp: self.ftp.close()
        except Exception:
            pass
        self.ftp = None

    def do(self, fn):
        """Run one step, reconnecting if the connection drops. Permanent (5xx) errors go to the caller."""
        last = None
        for n in range(TRIES):
            if not self.ftp: self.connect()
            try:
                return fn(self.ftp)
            except ftplib.error_perm:
                raise
            except NET as e:
                print(f"  connection dropped ({e}), reconnecting")
                self.close(); last = e
                time.sleep(WAIT * (n + 1))
        raise last

    def size(self, path):
        """Size on the server, or None when the file isn't there."""
        def go(f):
            f.voidcmd("TYPE I")
            return f.size(path)
        try:
            return self.do(go)
        except ftplib.error_perm:
            return None

    def read(self, path):
        def go(f):
            b = io.BytesIO(); f.retrbinary("RETR " + path, b.write); return b.getvalue()
        try:
            return self.do(go)
        except ftplib.error_perm:
            return None

    def mkdirs(self, path):
        cur = ""
        for part in path.strip("/").split("/"):
            cur += "/" + part
            if cur in self.made: continue
            try:
                self.do(lambda f: f.mkd(cur))
            except ftplib.error_perm:
                pass   # already there
            self.made.add(cur)

    def delete(self, path):
        try:
            self.do(lambda f: f.delete(path)); return True
        except ftplib.error_perm:
            return False

    def store(self, path, data):
        self.do(lambda f: f.storbinary("STOR " + path, io.BytesIO(data)))
        return self.size(path)

    def put(self, path, data):
        """Send under a temporary name, check it, then swap it in, so visitors never get half a file."""
        tmp = path + ".part"
        for _ in range(TRIES):
            try:
                got = self.store(tmp, data)
                if got == len(data):
                    try:
                        self.do(lambda f: f.rename(tmp, path))
                    except ftplib.error_perm:   # some servers won't rename over an existing file
                        self.store(path, data); self.delete(tmp)
                    got = self.size(path)
                    if got == len(data): return True
                print(f"  arrived as {got} of {len(data)} bytes, sending again")
            except ftplib.error_perm as e:
                print("  server said: " + str(e))
            time.sleep(WAIT)
        self.delete(tmp)
        return False


def main():
    files = {}
    for base, _, names in os.walk(LOCAL):
        for n in names:
            p = os.path.join(base, n)
            rel = os.path.relpath(p, LOCAL).replace(os.sep, "/")
            if not protected(rel):
                with open(p, "rb") as fh: files[rel] = fh.read()
    if "index.php" not in files: sys.exit("dir/index.php is missing. Stopping so the live site isn't emptied.")
    sha = {p: hashlib.sha1(d).hexdigest() for p, d in files.items()}
    s = Server(); s.connect()
    full = lambda p: ROOT.rstrip("/") + "/" + p

    def load(name):
        try:
            return json.loads(s.read(full(name)) or b"null")
        except ValueError:
            return None
    done = load(STATE) or {}
    old = load(OLD_STATE) or {}
    known = set(done) | {x["name"] for x in old.get("data", []) if x.get("type") == "file"}
    save = lambda: s.put(full(STATE), json.dumps(done).encode())

    # Pictures and fonts first, then shared code, then the pages people open.
    def rank(p):
        group = 0 if p.startswith("assets/") else 1 if not p.endswith(".php") else 2 if p in ("store.php", "parts.php", "database.php") else 3
        return (group, p)
    order = sorted(files, key=rank); bad = []; sent = same = gone = 0
    for i, p in enumerate(order, 1):
        if done.get(p) == sha[p] and s.size(full(p)) == len(files[p]):
            same += 1; continue
        print(f"[{i}/{len(order)}] {p}", flush=True)
        if "/" in p: s.mkdirs(ROOT + "/" + posixpath.dirname(p))
        if s.put(full(p), files[p]):
            done[p] = sha[p]; sent += 1
            if sent % 40 == 0: save()
        else:
            bad.append(p); done.pop(p, None)

    # Remove files an earlier version had. Only files this job uploaded before are ever considered.
    if not bad:
        for p in sorted(known - set(files)):
            if protected(p) or p in (STATE, OLD_STATE): continue
            gone += s.delete(full(p)); done.pop(p, None)
        if old: s.delete(full(OLD_STATE))
    save()
    print(f"\nSent {sent}, already correct {same}, removed {gone}.")
    if bad:
        sys.exit("These files did NOT upload correctly:\n  " + "\n  ".join(bad) +
                 "\nIf this keeps happening, check Resource Usage on InfinityFree: the disk or file limit may be full.")
    print("Every file on the server matches GitHub.")


if __name__ == "__main__":
    main()
