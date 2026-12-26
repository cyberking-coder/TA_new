"""Builds database/data/india-locations.json: State -> District -> [cities/towns].

Sources (both open data):
  * India Post all-India pincode directory (Government Open Data Licence - India),
    via the `india-pincode` npm package: data/pincodes.json.gz. Gives every post
    office with its district, state and coordinates. Districts come from here.
  * GeoNames populated places (CC BY 4.0), via the `cities.json` npm package:
    cities.json + admin1.json. Gives clean city/town names with coordinates.
Each GeoNames town is put in the district of the nearest post office in the
same state. India Post head offices (major towns) are added too.

Run:  python3 -I database/data/build_india_locations.py <pincodes.json.gz> <cities.json dir>
"""
import gzip, json, math, re, sys, collections, os, unicodedata

PIN, CJ = sys.argv[1], sys.argv[2]
OUT = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'india-locations.json')

STATES = {
    'ANDAMAN AND NICOBAR ISLANDS': 'Andaman and Nicobar Islands', 'ANDHRA PRADESH': 'Andhra Pradesh',
    'ARUNACHAL PRADESH': 'Arunachal Pradesh', 'ASSAM': 'Assam', 'BIHAR': 'Bihar', 'CHANDIGARH': 'Chandigarh',
    'CHHATTISGARH': 'Chhattisgarh', 'DELHI': 'Delhi', 'GOA': 'Goa', 'GUJARAT': 'Gujarat', 'HARYANA': 'Haryana',
    'HIMACHAL PRADESH': 'Himachal Pradesh', 'JAMMU AND KASHMIR': 'Jammu and Kashmir', 'JHARKHAND': 'Jharkhand',
    'KARNATAKA': 'Karnataka', 'KERALA': 'Kerala', 'LADAKH': 'Ladakh', 'LAKSHADWEEP': 'Lakshadweep',
    'MADHYA PRADESH': 'Madhya Pradesh', 'MAHARASHTRA': 'Maharashtra', 'MANIPUR': 'Manipur',
    'MEGHALAYA': 'Meghalaya', 'MIZORAM': 'Mizoram', 'NAGALAND': 'Nagaland', 'ODISHA': 'Odisha',
    'PUDUCHERRY': 'Puducherry', 'PUNJAB': 'Punjab', 'RAJASTHAN': 'Rajasthan', 'SIKKIM': 'Sikkim',
    'TAMIL NADU': 'Tamil Nadu', 'TELANGANA': 'Telangana',
    'THE DADRA AND NAGAR HAVELI AND DAMAN AND DIU': 'Dadra and Nagar Haveli and Daman and Diu',
    'TRIPURA': 'Tripura', 'UTTAR PRADESH': 'Uttar Pradesh', 'UTTARAKHAND': 'Uttarakhand', 'WEST BENGAL': 'West Bengal',
}
GEONAMES_STATE = {'Andaman and Nicobar': 'Andaman and Nicobar Islands'}

SMALL = {'and', 'of', 'the'}
def title(s):
    s = re.sub(r'\s+', ' ', s.strip())
    words = []
    for i, w in enumerate(s.split(' ')):
        lw = w.lower()
        if i and lw in SMALL:
            words.append(lw)
        elif re.fullmatch(r'(?:[a-z]\.)+[a-z]?\.?', lw):     # Y.S.R. -> Y.S.R.
            words.append(w.upper())
        else:
            words.append('-'.join(p[:1].upper() + p[1:].lower() for p in w.split('-')))
    return ' '.join(words)

def clean_town(name):
    # "Hānsi" -> "Hansi": plain spelling people type, and no accent duplicates.
    name = ''.join(ch for ch in unicodedata.normalize('NFKD', name) if not unicodedata.combining(ch))
    name = re.sub(r'\s+', ' ', name).strip()
    name = re.sub(r'\s*\(.*?\)\s*', ' ', name).strip()          # drop "(Pune)" style notes
    return name

# --- Post offices -----------------------------------------------------------
offices = []
districts = collections.defaultdict(set)
for r in json.load(gzip.open(PIN)):
    st = STATES.get(r['s'])
    if not st or not r.get('i'):
        continue
    dist = title(r['i'])
    districts[st].add(dist)
    try:
        lat, lng = float(r['a']), float(r['n'])
    except (TypeError, ValueError):
        continue
    if not (6 <= lat <= 38 and 68 <= lng <= 98):                 # bad coordinates
        continue
    offices.append((lat, lng, st, dist, r['t'], r['o']))

grid = collections.defaultdict(list)
for o in offices:
    grid[(int(o[0] * 4), int(o[1] * 4))].append(o)               # 0.25 degree cells

def km(a, b, c, d):
    p = math.pi / 180
    x = (d - b) * p * math.cos((a + c) / 2 * p)
    y = (c - a) * p
    return 6371 * math.hypot(x, y)

def nearest(lat, lng, state):
    best = None
    gx, gy = int(lat * 4), int(lng * 4)
    for ring in range(0, 4):
        for dx in range(-ring, ring + 1):
            for dy in range(-ring, ring + 1):
                if max(abs(dx), abs(dy)) != ring:
                    continue
                for o in grid.get((gx + dx, gy + dy), ()):
                    if state and o[2] != state:
                        continue
                    dd = km(lat, lng, o[0], o[1])
                    if best is None or dd < best[0]:
                        best = (dd, o)
        if best and best[0] < ring * 25:
            break
    return best

# --- Towns ------------------------------------------------------------------
a1 = {x['code'].split('.')[1]: x['name'] for x in json.load(open(os.path.join(CJ, 'admin1.json'))) if x['code'].startswith('IN.')}
towns = collections.defaultdict(lambda: collections.defaultdict(set))
placed = skipped = 0
for c in json.load(open(os.path.join(CJ, 'cities.json'))):
    if c.get('country') != 'IN':
        continue
    st = a1.get(c.get('admin1'))
    st = GEONAMES_STATE.get(st, st)
    lat, lng = float(c['lat']), float(c['lng'])
    hit = nearest(lat, lng, st if st in districts else None)
    if not hit or hit[0] > 40:
        skipped += 1
        continue
    name = clean_town(c['name'])
    if len(name) < 2:
        continue
    towns[hit[1][2]][hit[1][3]].add(name)
    placed += 1

key = lambda n: re.sub(r'[^a-z]', '', n.lower())

# A district named after its main town gets that town, even if the town's
# map point fell nearer another district's post office (e.g. Mumbai).
for st, dists in districts.items():
    for dist in dists:
        k = key(dist)
        for other, names in list(towns[st].items()):
            for n in list(names):
                if key(n) == k and other != dist:
                    names.discard(n)
                    towns[st][dist].add(n)

# Head offices are in the main town of their area: add them where a district
# has few towns. Skip post-office-only names ("Lucknow Gpo", "Pune City").
NOT_TOWN = re.compile(r'\b(gpo|ho|ro|city|chowk|central|cantt|sector|bazar|road|market|nagar)\b', re.I)
for o in offices:
    if o[4] != 'HO':
        continue
    name = title(clean_town(re.sub(r'\s+H\.?O\.?$', '', o[5], flags=re.I)))
    have = {key(n) for n in towns[o[2]][o[3]]}
    if re.fullmatch(r"[A-Za-z .'-]{2,}", name) and not NOT_TOWN.search(name) and key(name) not in have:
        towns[o[2]][o[3]].add(name)

# Last resort: a district with no towns lists its own name (usually its HQ town).
for st, dists in districts.items():
    for dist in dists:
        if not towns[st][dist]:
            towns[st][dist].add(dist)

out = {}
for st in sorted(districts):
    out[st] = {}
    for dist in sorted(districts[st]):
        names = {}
        for n in towns[st][dist]:
            names.setdefault(n.lower(), n)                     # case-insensitive de-dupe
        out[st][dist] = sorted(names.values(), key=str.lower)

json.dump(out, open(OUT, 'w'), ensure_ascii=False, separators=(',', ':'), sort_keys=False)
print('states', len(out), 'districts', sum(len(v) for v in out.values()),
      'towns', sum(len(t) for v in out.values() for t in v.values()), 'placed', placed, 'skipped', skipped,
      'empty districts', sum(1 for v in out.values() for t in v.values() if not t))
