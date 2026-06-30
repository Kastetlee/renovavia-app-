import os
files = ["meeting-mrtexpert-02jun.html","presentation-memo.html","reshenie-1.html","spravka-finotchet.html","spravka-shtat.html","subscription-agreement.html","ustav-23.html","uvedomlenie-rospotrebnadzor.html"]
for fn in files:
    path = os.path.join("/var/www/renovavia", fn)
    with open(path,"rb") as f:
        data = f.read()
    uffd = data.count(b"\xef\xbf\xbd")
    size = len(data)
    status = "OK" if uffd == 0 else "BROKEN"
    print(f"{fn}: size={size}, U+FFFD={uffd}, {status}")