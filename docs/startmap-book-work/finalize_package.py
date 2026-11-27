from pathlib import Path
from lxml import etree
import json,zipfile,hashlib,re
W=Path(__file__).parent
R=Path('D:/SếpViet/Nhom4_N_tier.docx')
F=W.parent/'Bao_cao_do_an_StartMap_TranQuocKhanh_16112026.docx'
NS={'w':'http://schemas.openxmlformats.org/wordprocessingml/2006/main','v':'urn:schemas-microsoft-com:vml'}
q=lambda n:'{'+NS['w']+'}'+n
with zipfile.ZipFile(F) as z:
    infos=z.infolist(); parts={i.filename:z.read(i.filename) for i in infos}
with zipfile.ZipFile(R) as z:
    original={n:z.read(n) for n in z.namelist()}
body=etree.fromstring(parts['word/document.xml'])
assert not body.xpath('//w:numPr/w:numId[not(@w:val="0")]',namespaces=NS)
assert not body.xpath('//w:footnoteReference|//w:endnoteReference',namespaces=NS)
preserved=['word/media/image1.jpeg','word/theme/theme1.xml','word/fontTable.xml','word/numbering.xml','word/footnotes.xml','word/endnotes.xml','word/webSettings.xml']
for n in preserved:parts[n]=original[n]
styles=etree.fromstring(parts['word/styles.xml'])
for s in styles.findall(q('style')):
    name=s.find(q('name'))
    if name is None or not re.fullmatch(r'toc\s*[123]',name.get(q('val'),'').lower()):continue
    rp=s.find(q('rPr'))
    if rp is None:rp=etree.SubElement(s,q('rPr'))
    for tag,attrs in [('rFonts',{'ascii':'Times New Roman','hAnsi':'Times New Roman','eastAsia':'Times New Roman','cs':'Times New Roman'}),('sz',{'val':'24'}),('color',{'val':'000000'})]:
        e=rp.find(q(tag))
        if e is None:e=etree.SubElement(rp,q(tag))
        e.attrib.clear()
        for k,v in attrs.items():e.set(q(k),v)
    pp=s.find(q('pPr'))
    if pp is None:pp=etree.SubElement(s,q('pPr'))
    sp=pp.find(q('spacing'))
    if sp is None:sp=etree.SubElement(pp,q('spacing'))
    for k,v in {'before':'0','after':'40','line':'240','lineRule':'auto'}.items():sp.set(q(k),v)
parts['word/styles.xml']=etree.tostring(styles,xml_declaration=True,encoding='UTF-8',standalone=True)
settings=etree.fromstring(parts['word/settings.xml'])
uf=settings.find(q('updateFields'))
if uf is not None:uf.set(q('val'),'false')
parts['word/settings.xml']=etree.tostring(settings,xml_declaration=True,encoding='UTF-8',standalone=True)
tmp=F.with_suffix('.qa.docx')
with zipfile.ZipFile(tmp,'w',zipfile.ZIP_DEFLATED) as z:
    for info in infos:z.writestr(info,parts[info.filename])
tmp.replace(F)
text=' '.join(body.xpath('//w:t/text()',namespaces=NS))
for unwanted in ['88888888','local_root_change_me','ỨNG DỤNG HỖ TRỢ PHÁT TRIỂN','Nhóm 4']:
    assert unwanted not in text, unwanted
assert '5 bản ghi thử nghiệm' in text
assert '201' in text and '202' in text
assert all(parts[n]==original[n] for n in preserved)
assert hashlib.sha256(R.read_bytes()).hexdigest()==json.loads((W/'template-parts.json').read_text(encoding='utf-8'))['sha256']
manifest={'reference_unchanged':True,'preserved_parts':preserved,'sections':len(body.xpath('//w:sectPr',namespaces=NS)),
 'figures':len(body.xpath('//w:p[w:pPr/w:pStyle/@w:val="BookCaptionFigure"]',namespaces=NS)),
 'captions_expected':17,'tables_expected':21,'tables_total_with_cover_and_usecases':len(body.xpath('//w:tbl',namespaces=NS)),
 'bytes':F.stat().st_size,'sha256':hashlib.sha256(F.read_bytes()).hexdigest(),'field_cache':'Updated in Microsoft Word; automatic reflow on open disabled; fields remain editable.'}
(W/'final-package-audit.json').write_text(json.dumps(manifest,ensure_ascii=False,indent=2),encoding='utf-8')
print(json.dumps(manifest,ensure_ascii=False))
