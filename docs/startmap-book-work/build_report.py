from pathlib import Path
from copy import deepcopy
import hashlib, json, shutil
from docx import Document
from docx.shared import Cm, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH, WD_BREAK, WD_TAB_ALIGNMENT
from docx.enum.section import WD_SECTION_START
from docx.enum.style import WD_STYLE_TYPE
from docx.oxml import OxmlElement
from docx.oxml.ns import qn

W=Path(__file__).parent
REF=Path('D:/SếpViet/Nhom4_N_tier.docx')
OUT=W.parent/'Bao_cao_do_an_StartMap_TranQuocKhanh_16112026.docx'
baseline=json.loads((W/'template-parts.json').read_text(encoding='utf-8'))
assert hashlib.sha256(REF.read_bytes()).hexdigest()==baseline['sha256']
shutil.copy2(REF,OUT)
d=Document(OUT)
for i in [10,32]:
    p=d.paragraphs[i]
    for r in list(p._p)[1:]:p._p.remove(r)
    p.style=d.styles['Title']
    r=p.add_run('XÂY DỰNG WEBSITE TRA CỨU\nVÀ ĐÓNG GÓP TIỆN ÍCH CỘNG ĐỒNG\nSTARTMAP TẠI KHU VỰC TRÀ VINH')
    r.font.name='Times New Roman';r.font.size=Pt(18);r.bold=True;r.font.color.rgb=RGBColor(0,0,0)
    p.alignment=WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.first_line_indent=Cm(0)
    p.paragraph_format.space_before=Pt(0);p.paragraph_format.space_after=Pt(0)
    p.paragraph_format.line_spacing=1.0
for i in [7,29]:
    p=d.paragraphs[i];p.runs[0].text='BÁO CÁO ĐỒ ÁN'
for p in list(d.paragraphs)[42:]:
    p._p.getparent().remove(p._p)

def style(name,size=13,bold=False,base='NoiDung'):
    s=d.styles[name] if name in d.styles else d.styles.add_style(name,WD_STYLE_TYPE.PARAGRAPH)
    if name!=base:s.base_style=d.styles[base]
    s.font.name='Times New Roman';s.font.size=Pt(size);s.font.bold=bold;s.font.color.rgb=RGBColor(0,0,0)
    rf=s.element.get_or_add_rPr().get_or_add_rFonts()
    for a in ['ascii','hAnsi','eastAsia','cs']:rf.set(qn('w:'+a),'Times New Roman')
    for a in ['asciiTheme','hAnsiTheme','eastAsiaTheme','cstheme']:
        if qn('w:'+a) in rf.attrib:del rf.attrib[qn('w:'+a)]
    pf=s.paragraph_format;pf.space_before=Pt(0);pf.space_after=Pt(5);pf.line_spacing=1.4;pf.first_line_indent=Cm(.8);pf.widow_control=True
    for tag in ['pBdr','numPr']:
        for e in s.element.xpath('./w:pPr/w:'+tag):e.getparent().remove(e)
    for e in s.element.xpath('./w:rPr/w:color'):
        for a in ['themeColor','themeTint','themeShade']:
            e.attrib.pop(qn('w:'+a),None)
    return s

style('Book Body')
for name,size in [('Heading 1',15),('Heading 2',14),('Heading 3',13)]:
    s=style(name,size,True);s.paragraph_format.first_line_indent=Cm(0);s.paragraph_format.keep_with_next=True;s.paragraph_format.keep_together=True
    s.paragraph_format.space_before=Pt(10);s.paragraph_format.space_after=Pt(7)
    s.paragraph_format.alignment=WD_ALIGN_PARAGRAPH.CENTER if name=='Heading 1' else WD_ALIGN_PARAGRAPH.LEFT
    s.paragraph_format.page_break_before=(name=='Heading 1')
for name,size,bold in [('Book Front',15,True),('Book Caption Figure',11.5,False),('Book Caption Table',11.5,False),('Book Table',11.5,False),('Book Code',10.5,False),('Book Small',11.5,False)]:
    s=style(name,size,bold);s.paragraph_format.first_line_indent=Cm(0);s.paragraph_format.line_spacing=1.12;s.paragraph_format.alignment=WD_ALIGN_PARAGRAPH.LEFT
    if 'Caption' in name or name=='Book Front':s.paragraph_format.alignment=WD_ALIGN_PARAGRAPH.CENTER
    if name=='Book Front':s.paragraph_format.space_after=Pt(18)
    if name=='Book Caption Table':s.paragraph_format.keep_with_next=True
    if name=='Book Code':s.font.name='Consolas'
for name in ['TOC 1','TOC 2','TOC 3']:
    s=style(name,12.5,False,'Normal');s.paragraph_format.first_line_indent=Cm(0);s.paragraph_format.space_after=Pt(2);s.paragraph_format.line_spacing=1.05
    s.paragraph_format.left_indent=Cm(.5 if name=='TOC 2' else 0)
# The retained cover font and furniture remain unchanged.
ts=d.styles['Title'];ts.font.name='Times New Roman';ts.font.size=Pt(18);ts.font.color.rgb=RGBColor(0,0,0)
for e in ts.element.xpath('./w:pPr/w:pBdr'):e.getparent().remove(e)

def field(p,code,result=''):
    r=p.add_run();f=OxmlElement('w:fldChar');f.set(qn('w:fldCharType'),'begin');r._r.append(f)
    t=OxmlElement('w:instrText');t.set(qn('xml:space'),'preserve');t.text=' '+code+' ';p.add_run()._r.append(t)
    f=OxmlElement('w:fldChar');f.set(qn('w:fldCharType'),'separate');p.add_run()._r.append(f)
    if result:p.add_run(result)
    f=OxmlElement('w:fldChar');f.set(qn('w:fldCharType'),'end');p.add_run()._r.append(f)

def footer(s,fmt='decimal'):
    s.footer.is_linked_to_previous=False
    p=s.footer.paragraphs[0]
    for c in list(p._p):
        if c.tag!=qn('w:pPr'):p._p.remove(c)
    p.style=d.styles['Book Small'];p.paragraph_format.space_after=Pt(0);p.paragraph_format.first_line_indent=Cm(0)
    if not p._p.xpath('./w:pPr/w:pBdr'):
        border=OxmlElement('w:pBdr');top=OxmlElement('w:top');top.set(qn('w:val'),'thinThickSmallGap');top.set(qn('w:sz'),'24');top.set(qn('w:space'),'1');top.set(qn('w:color'),'000000');border.append(top);p._p.get_or_add_pPr().append(border)
    p.paragraph_format.tab_stops.add_tab_stop(Cm(16),WD_TAB_ALIGNMENT.RIGHT)
    p.add_run('Trần Quốc Khánh\t');field(p,'PAGE','1')
    pn=s._sectPr.find(qn('w:pgNumType'))
    if pn is None:pn=OxmlElement('w:pgNumType');s._sectPr.append(pn)
    pn.set(qn('w:start'),'1');pn.set(qn('w:fmt'),fmt)
    s.header_distance=Cm(1);s.footer_distance=Cm(1)

front=d.sections[-1];footer(front,'lowerRoman')
for e in front._sectPr.xpath('./w:pgBorders'):e.getparent().remove(e)

def p(text='',style_name='Book Body',bold=False):
    z=d.add_paragraph(style=style_name);r=z.add_run(text);r.bold=bold if bold else None;return z
def paras(t):
    for s in t.strip().split('\n\n'):
        p(' '.join(s.strip().splitlines()))
def h1(t):return d.add_paragraph(t,'Heading 1')
def h2(t):return d.add_paragraph(t,'Heading 2')
def h3(t):return d.add_paragraph(t,'Heading 3')
def newpage():d.add_page_break()
def fronttitle(t):p(t,'Book Front')
FCOUNT=0;TCOUNT=0
def fig(file,caption,width=15.7):
    global FCOUNT
    FCOUNT+=1
    z=p();z.paragraph_format.first_line_indent=Cm(0);z.paragraph_format.space_before=Pt(6);z.paragraph_format.space_after=Pt(4);z.paragraph_format.line_spacing=1.0;z.paragraph_format.keep_with_next=True;z.alignment=WD_ALIGN_PARAGRAPH.CENTER
    z.add_run().add_picture(str(W/file),width=Cm(width))
    c=p(style_name='Book Caption Figure');c.add_run('Hình ');field(c,'SEQ Hinh \\* ARABIC',str(FCOUNT));c.add_run('  '+caption)
    return FCOUNT
def table(headers,rows,widths=None,caption=None):
    global TCOUNT
    if caption:
        TCOUNT+=1;c=p(style_name='Book Caption Table');c.add_run('Bảng ');field(c,'SEQ Bang \\* ARABIC',str(TCOUNT));c.add_run('  '+caption)
    t=d.add_table(rows=1,cols=len(headers));t.autofit=False
    if widths is None:widths=[16/len(headers)]*len(headers)
    t.alignment=1
    for i,width in enumerate(widths):t.columns[i].width=Cm(width)
    for i,tx in enumerate(headers):t.rows[0].cells[i].text=tx
    for row in rows:
        cells=t.add_row().cells
        for i,tx in enumerate(row):cells[i].text=str(tx)
    pr=t._tbl.tblPr
    for ch in pr.xpath('./w:tblBorders'):pr.remove(ch)
    borders=OxmlElement('w:tblBorders')
    for edge in ['top','left','bottom','right','insideH','insideV']:
        el=OxmlElement('w:'+edge);el.set(qn('w:val'),'single');el.set(qn('w:sz'),'4');el.set(qn('w:color'),'A9B4AF');borders.append(el)
    pr.append(borders)
    atomic=len(rows)<=8 and sum(len(str(c)) for row in rows for c in row)<1600
    for ri,row in enumerate(t.rows):
        trPr=row._tr.get_or_add_trPr();cant=OxmlElement('w:cantSplit');trPr.append(cant)
        if ri==0:repeat=OxmlElement('w:tblHeader');trPr.append(repeat)
        for ci,c in enumerate(row.cells):
            c.width=Cm(widths[ci]);tcpr=c._tc.get_or_add_tcPr()
            mar=OxmlElement('w:tcMar')
            for side,sz in [('top',85),('bottom',85),('left',95),('right',95)]:
                el=OxmlElement('w:'+side);el.set(qn('w:w'),str(sz));el.set(qn('w:type'),'dxa');mar.append(el)
            tcpr.append(mar)
            if ri==0:
                sh=OxmlElement('w:shd');sh.set(qn('w:fill'),'E9EFEB');tcpr.append(sh)
            for pp in c.paragraphs:
                pp.style=d.styles['Book Table'];pp.paragraph_format.space_after=Pt(2);pp.paragraph_format.space_before=Pt(1)
                if atomic:pp.paragraph_format.keep_with_next=ri<len(t.rows)-1
                elif ri<2 or ri==len(t.rows)-2:pp.paragraph_format.keep_with_next=True
                for r in pp.runs:r.bold=ri==0
    p('', 'Book Small').paragraph_format.space_after=Pt(2)
    return t

fronttitle('LỜI MỞ ĐẦU')
paras('''Báo cáo trình bày quá trình xây dựng StartMap, website tra cứu và đóng góp địa điểm tiện ích cộng đồng tại khu vực Trà Vinh. Nội dung được tổng hợp từ mã nguồn, cơ sở dữ liệu và giao diện của đồ án tại ngày 16 tháng 11 năm 2026, phục vụ việc báo cáo tiến độ, đánh giá kết quả và định hướng hoàn thiện sản phẩm.

StartMap tập trung vào nhu cầu tìm các tiện ích thiết yếu trên bản đồ, lưu lại địa điểm cần dùng và bổ sung thông tin thông qua cơ chế đóng góp có kiểm duyệt. Phạm vi địa lý gồm bốn phường Trà Vinh, Hòa Thuận, Nguyệt Hóa và Long Đức thuộc tỉnh Vĩnh Long sau sắp xếp đơn vị hành chính. Tên Trà Vinh trong báo cáo được dùng để chỉ khu vực nghiên cứu.

Trong quá trình thực hiện, em vận dụng kiến thức phát triển ứng dụng web, thiết kế cơ sở dữ liệu quan hệ, xử lý dữ liệu bản đồ và kiểm thử phần mềm. Em xin cảm ơn TS. Thạch Kọng Saoane đã hướng dẫn và góp ý để em xác định phạm vi đề tài, điều chỉnh dữ liệu địa phương và từng bước hoàn thiện hệ thống.

Báo cáo mô tả kết quả đã triển khai, đồng thời chỉ ra các nội dung còn hạn chế như độ đầy đủ của dữ liệu địa điểm, cấu hình gửi thư điện tử và một số chức năng cài đặt tài khoản. Các ảnh chụp trong phần triển khai lấy từ ứng dụng đang chạy; các sơ đồ được xây dựng từ cấu trúc mã nguồn hiện có. Kết quả kiểm thử được ghi theo lần chạy phục vụ báo cáo, không thay thế cho đánh giá nghiệm thu toàn diện.''')
p('Vĩnh Long, ngày 16 tháng 11 năm 2026','Book Small').alignment=WD_ALIGN_PARAGRAPH.RIGHT
p('Sinh viên thực hiện\nTrần Quốc Khánh','Book Small').alignment=WD_ALIGN_PARAGRAPH.RIGHT
newpage();fronttitle('TÓM TẮT BÁO CÁO')
paras('''StartMap là website hỗ trợ tra cứu địa điểm tiện ích cộng đồng theo tên, địa chỉ, loại tiện ích và phường. Người dùng có thể quan sát ranh giới khu vực, chọn ghim trên bản đồ để xem thông tin, lưu địa điểm vào tài khoản cá nhân và gửi địa điểm mới để quản trị viên xét duyệt. Quản trị viên quản lý loại tiện ích, địa điểm, trạng thái hiển thị và tài khoản người dùng.

Ứng dụng sử dụng Laravel 13 trên PHP 8.4, MySQL 8.4, Blade, Bootstrap, JavaScript và Leaflet. Bản đồ nền lấy từ OpenStreetMap; lớp ranh giới dùng GeoJSON cho bốn phường thuộc phạm vi nghiên cứu. Mã nguồn tổ chức theo MVC, bổ sung FormRequest để kiểm tra đầu vào và các lớp Service cho nghiệp vụ cần giao dịch dữ liệu.

Tại thời điểm báo cáo, dữ liệu có 9 loại tiện ích hoạt động và 28 điểm công khai, gồm 22 bản ghi nhập từ nguồn tham khảo, 1 điểm ATM nhập tay và 5 bản ghi thử nghiệm. Cơ sở dữ liệu ban_do_tien_ich có 14 bảng, trong đó 6 bảng nghiệp vụ. Tên bảng sử dụng tiếng Việt không dấu, còn tên cột và các giá trị kỹ thuật giữ theo quy ước trong mã nguồn; tên địa điểm và nội dung hiển thị được lưu tiếng Việt có dấu.

Các chức năng xác thực, đóng góp, lưu địa điểm, thay ảnh đại diện và kiểm duyệt đã có xử lý phía máy chủ. Chức năng quên mật khẩu có cơ chế tạo liên kết và đặt lại mật khẩu, nhưng môi trường hiện tại ghi thư vào nhật ký, chưa gửi thư tới hộp thư thật. Giao diện đổi email và đổi mật khẩu trong trang Tài khoản chưa có xử lý lưu.

Năm bộ kiểm thử chức năng được chạy riêng trên SQLite tạm với tổng cộng 202 bài kiểm thử: 201 bài đạt và 1 bài chưa đạt do còn kiểm tra dòng chữ của giao diện cũ. Kiểm tra cơ sở dữ liệu MySQL bằng lệnh chuyên dụng ghi nhận 78 tiêu chí đạt trong phạm vi kiểm tra của công cụ. Dữ liệu địa điểm chưa được khảo sát thực địa toàn bộ; sản phẩm hiện phù hợp cho trình diễn và tiếp tục hoàn thiện.''')
p('Từ khóa: StartMap; tiện ích cộng đồng; bản đồ số; Laravel; kiểm duyệt địa điểm.','Book Small')
newpage();fronttitle('MỤC LỤC');field(p(style_name='Book Small'),'TOC \\h \\z \\t "Heading 1,1,Heading 2,2"','Mục lục sẽ được cập nhật trong Word')
newpage();fronttitle('DANH MỤC HÌNH');field(p(style_name='Book Small'),'TOC \\h \\z \\t "Book Caption Figure,1"','Danh mục hình')
newpage();fronttitle('DANH MỤC BẢNG');field(p(style_name='Book Small'),'TOC \\h \\z \\t "Book Caption Table,1"','Danh mục bảng')
newpage();fronttitle('DANH MỤC TỪ VIẾT TẮT')
table(['Từ viết tắt','Diễn giải'],[
('API','Giao diện lập trình ứng dụng, dùng để trao đổi dữ liệu giữa trình duyệt và máy chủ.'),('CRUD','Các thao tác tạo, đọc, cập nhật và xóa dữ liệu.'),('CSRF','Giả mạo yêu cầu từ một trang khác đối với phiên đăng nhập.'),('CSDL','Cơ sở dữ liệu.'),('ERD','Sơ đồ thực thể và quan hệ.'),('FK và PK','Khóa ngoại và khóa chính trong cơ sở dữ liệu quan hệ.'),('GeoJSON','Định dạng JSON biểu diễn đối tượng địa lý.'),('HTTP','Giao thức trao đổi thông tin giữa trình duyệt và máy chủ web.'),('MVC','Mô hình tổ chức Model, View và Controller.'),('ORM','Ánh xạ đối tượng trong mã nguồn với dữ liệu quan hệ.'),('OSM','OpenStreetMap, nguồn bản đồ mở.'),('SMTP','Giao thức gửi thư điện tử.'),('UI','Giao diện người dùng.'),('URL','Địa chỉ tài nguyên trên mạng.')],[3,13])

main=d.add_section(WD_SECTION_START.NEW_PAGE)
main.left_margin=Cm(3);main.right_margin=Cm(2);main.top_margin=Cm(2);main.bottom_margin=Cm(2);footer(main)

h1('CHƯƠNG 1  TỔNG QUAN ĐỀ TÀI')
h2('1.1  Lý do chọn đề tài')
paras('''Khi cần tìm ATM, trạm xăng, hiệu thuốc hoặc bãi đỗ xe, người sử dụng cần biết đồng thời địa điểm ở đâu, thuộc loại tiện ích nào và có phù hợp với khu vực mình đang quan tâm hay không. Thông tin nằm rải rác trong nhiều danh bạ và bản đồ làm cho việc chọn lọc, kiểm tra nguồn và tổ chức dữ liệu theo phạm vi địa phương trở nên khó theo dõi.

Trong bối cảnh thay đổi đơn vị hành chính, một địa chỉ có thể còn xuất hiện theo cách gọi cũ trong nguồn dữ liệu. Vì vậy, đề tài lựa chọn phạm vi cụ thể gồm bốn phường của khu vực Trà Vinh, sử dụng lớp ranh giới mới để hỗ trợ quan sát và lọc vị trí. Cách tiếp cận này giúp giới hạn khối lượng dữ liệu cần quản lý và tạo điều kiện kiểm tra sự phù hợp của từng địa điểm.

StartMap được xây dựng theo hướng người dùng tra cứu dữ liệu đã công khai, còn thông tin mới cần qua bước xét duyệt. Cơ chế này vừa cho phép cộng đồng bổ sung địa điểm, vừa giúp người quản lý kiểm soát nội dung trước khi đưa lên bản đồ. Đề tài là cơ hội kết hợp kiến thức web với một bài toán dữ liệu địa lý có phạm vi rõ ràng.''')
h2('1.2  Mục tiêu của đề tài')
paras('''Mục tiêu tổng quát là xây dựng website hỗ trợ người dùng tìm kiếm và đóng góp thông tin tiện ích cộng đồng tại khu vực nghiên cứu, đồng thời cung cấp công cụ quản trị dữ liệu có phân quyền. Sản phẩm cần thể hiện được chu trình từ nhập thông tin, kiểm tra dữ liệu, xét duyệt đến hiển thị trên bản đồ.

Về phía người sử dụng, hệ thống cần có bản đồ dễ quan sát, các biểu tượng phân biệt loại tiện ích, bộ lọc theo tên hoặc địa chỉ và theo phường. Sau khi đăng nhập, người dùng có thể lưu địa điểm, theo dõi danh sách đóng góp của mình và cập nhật ảnh đại diện.

Về phía quản trị, hệ thống cần hỗ trợ quản lý danh mục và địa điểm, duyệt hoặc từ chối đóng góp kèm lý do, điều khiển công khai, xóa mềm và khôi phục. Về kỹ thuật, dữ liệu cần có khóa và ràng buộc phù hợp, thao tác quan trọng sử dụng giao dịch, còn việc phân quyền phải được kiểm tra ở máy chủ.''')
h2('1.3  Đối tượng và phạm vi nghiên cứu')
table(['Nội dung','Phạm vi xác định'],[
('Đối tượng sử dụng','Khách truy cập, thành viên có tài khoản và quản trị viên.'),('Không gian','Bốn phường Trà Vinh, Hòa Thuận, Nguyệt Hóa, Long Đức thuộc tỉnh Vĩnh Long sau sắp xếp năm 2025 [1].'),('Nhóm tiện ích','Khách sạn, ATM, cho thuê ô tô, rửa xe ô tô, trạm sạc, trạm xăng, bệnh viện, bãi đỗ xe và hiệu thuốc.'),('Nền tảng','Website chạy trên trình duyệt máy tính và giao diện thích ứng với thiết bị di động.'),('Mốc báo cáo','Hiện trạng mã nguồn, giao diện và số liệu đọc từ ứng dụng ngày 16/11/2026.'),('Giới hạn','Chưa tích hợp đặt chỗ, thanh toán, đánh giá sao, chỉ đường theo lộ trình hoặc xác nhận giờ mở cửa theo thời gian thực.')],[3.5,12.5],caption='Phạm vi thực hiện đề tài')
paras('''Từ Trà Vinh trong tên đề tài chỉ khu vực nghiên cứu, không được dùng để khẳng định đây là tên tỉnh hiện hành. Nghị quyết số 1687/NQ-UBTVQH15 là căn cứ tham khảo về đơn vị hành chính [1]. Lớp đa giác được lấy từ nguồn dữ liệu kỹ thuật có lưu phiên bản và được trình bày như ranh giới tham khảo, không phải sản phẩm đo đạc địa chính.''')
h2('1.4  Phương pháp thực hiện')
paras('''Đề tài được triển khai theo nhóm chức năng, bắt đầu từ yêu cầu của ba tác nhân và trạng thái địa điểm. Cơ sở dữ liệu được thiết kế theo quan hệ; các phần bổ sung được cập nhật bằng migration.

Phần triển khai kết hợp Blade với các mô-đun JavaScript theo trang. Dữ liệu tham khảo được chuẩn hóa, kiểm tra trùng và tọa độ trước khi nhập. Các thao tác phân quyền, ảnh và chuyển trạng thái được kiểm thử tách biệt với dữ liệu trình diễn.

Kết quả được đánh giá qua kịch bản sử dụng, kiểm thử và tính nhất quán dữ liệu. Đề tài chưa có phép đo hiệu năng ở quy mô lớn hoặc đánh giá an toàn độc lập.''')
paras('''Sáu chương trình bày tổng quan, công nghệ, thiết kế, triển khai, kiểm thử và kết luận. Tài liệu tham khảo cùng các phụ lục đặt ở cuối báo cáo.''')

h1('CHƯƠNG 2  CƠ SỞ LÝ THUYẾT VÀ CÔNG NGHỆ')
h2('2.1  Tổ chức ứng dụng theo MVC và các lớp xử lý')
paras('''Trong đồ án, Model biểu diễn dữ liệu và quan hệ như người dùng, loại tiện ích hoặc địa điểm; View tạo giao diện; Controller tiếp nhận yêu cầu và phối hợp các lớp liên quan. Những tác vụ như gửi đóng góp, xét duyệt hoặc thay đổi trạng thái tài khoản được đưa vào Service để tránh dồn toàn bộ quy tắc vào phần giao diện.

Phân tầng logic của StartMap gồm lớp trình bày, lớp xử lý ứng dụng và lớp truy cập dữ liệu. Các lớp được tổ chức trong cùng dự án Laravel. Cần phân biệt cách chia trách nhiệm này với triển khai N-tier vật lý: hiện tại đồ án có dịch vụ web và cơ sở dữ liệu tách container, nhưng lớp nghiệp vụ chưa chạy như một dịch vụ độc lập. Vì vậy, báo cáo mô tả hệ thống là ứng dụng Laravel có phân lớp, không khẳng định đã xây dựng kiến trúc dịch vụ phân tán.''')
h2('2.2  Laravel và các thành phần phía máy chủ')
paras('''Laravel cung cấp các thành phần định tuyến, middleware, kiểm tra dữ liệu, giao diện Blade, ánh xạ Eloquent, migration và công cụ kiểm thử; các nhóm chức năng này được mô tả trong tài liệu chính thức [2]. Trong StartMap, Route xác định địa chỉ và phương thức HTTP, Middleware kiểm tra trạng thái đăng nhập và quyền, FormRequest kiểm tra dữ liệu đầu vào, còn Controller trả trang HTML hoặc JSON.

Việc chọn Laravel phù hợp với đồ án vì các phần xác thực, quan hệ dữ liệu và biểu mẫu có thể được tổ chức theo cùng một quy ước. Các lớp Service của dự án xử lý những bước cần tính nhất quán, ví dụ vừa đổi trạng thái địa điểm vừa ghi nhật ký duyệt. Các mô hình sử dụng tên bảng được khai báo rõ để tương thích với tên tiếng Việt không dấu.

Phụ thuộc trực tiếp của dự án yêu cầu Laravel dòng 13 và môi trường chạy dùng PHP 8.4. Trong lần kiểm thử phục vụ báo cáo, PHP báo phiên bản 8.4.27 và PHPUnit 12.5.38. Các phiên bản cụ thể được lấy từ môi trường thực thi và tệp quản lý phụ thuộc, không dựa vào tên gọi chung của công nghệ.''')
h2('2.3  MySQL và quản lý dữ liệu quan hệ')
paras('''MySQL được dùng để lưu các thực thể và quan hệ nghiệp vụ. Cơ chế khóa ngoại hỗ trợ kiểm soát bản ghi tham chiếu và hành vi khi xóa dữ liệu [3]. Trong thiết kế của đồ án, địa điểm tham chiếu danh mục và người gửi; ảnh và nhật ký tham chiếu địa điểm. Điều này giúp hạn chế tình trạng dữ liệu con tồn tại mà không có bản ghi cha.

Các bảng nghiệp vụ dùng InnoDB và bộ ký tự utf8mb4. Dữ liệu tên, địa chỉ và mô tả tiếng Việt được giữ có dấu. Những ràng buộc cụ thể như phạm vi kinh vĩ độ, trạng thái được công khai và lý do từ chối được thể hiện trong migration và được kiểm tra lại bằng công cụ kiểm tra cơ sở dữ liệu của dự án.

Hệ thống sử dụng xóa mềm đối với địa điểm. Bản ghi có deleted_at được xem là nằm trong thùng rác; truy vấn công khai loại các bản ghi này. Việc khôi phục được thực hiện ở trạng thái ẩn để quản trị viên kiểm tra trước khi hiển thị trở lại.''')
h2('2.4  Leaflet và dữ liệu bản đồ')
paras('''Leaflet 1.9.4 cung cấp thành phần bản đồ, lớp nền, ghim, cửa sổ thông tin và lớp GeoJSON [4]. Đồ án dùng các khả năng này để hiển thị điểm tiện ích và ranh giới bốn phường. Mỗi loại tiện ích có biểu tượng riêng, giúp người dùng nhận ra ATM, trạm sạc hoặc hiệu thuốc nhanh hơn so với đánh số thứ tự đơn thuần.

GeoJSON trong dự án là FeatureCollection gồm bốn đối tượng MultiPolygon. Tệp lưu tên phường, mã, slug, hộp bao và thông tin nguồn. Trình duyệt dùng đa giác để vẽ lớp ranh giới; máy chủ dùng cùng tệp để giới hạn kết quả tra cứu. Cách dùng chung nguồn giúp giảm nguy cơ bộ lọc phía máy chủ và bản đồ phía trình duyệt sử dụng hai phạm vi khác nhau.

Bản đồ nền OpenStreetMap là nguồn dữ liệu mở có yêu cầu ghi công người đóng góp và tuân thủ giấy phép ODbL [5]. Ứng dụng giữ thông tin ghi công trên bản đồ. Trong báo cáo, các ảnh chụp bản đồ giữ phần ghi công nguồn; các địa điểm bổ sung cũng lưu URL để hỗ trợ truy vết.''')
h2('2.5  Giao diện và công cụ phát triển')
table(['Thành phần','Vai trò trong đồ án'],[
('Blade và Bootstrap 5.3','Dựng trang, biểu mẫu, hộp thoại và bố cục thích ứng.'),('JavaScript và Vite','Tách mô-đun theo trang, gọi API, đồng bộ danh sách với bản đồ, biên dịch tài nguyên.'),('Docker Compose','Định nghĩa dịch vụ web, MySQL và phpMyAdmin; Compose quản lý ứng dụng nhiều container qua một tệp cấu hình [6].'),('PHPUnit','Kiểm thử chức năng xác thực, quản trị, tài khoản, địa điểm công khai và đóng góp.'),('phpMyAdmin','Quan sát cấu trúc và dữ liệu MySQL trong môi trường phát triển; không thay thế chức năng quản trị nghiệp vụ.')],[4,12],caption='Công nghệ và công cụ sử dụng')
h2('2.6  Nguyên tắc bảo vệ dữ liệu trong phạm vi đồ án')
paras('''Các yêu cầu cập nhật đi qua phiên đăng nhập và kiểm tra CSRF của ứng dụng. Quyền quản trị được kiểm tra phía máy chủ, không chỉ thông qua việc ẩn nút trên giao diện. Các trường nhạy cảm như vai trò, người duyệt và trạng thái công khai không được cho phép tùy ý từ biểu mẫu của thành viên.

Mật khẩu được lưu dưới dạng băm. Ảnh đóng góp và ảnh đại diện nằm trong kho tệp riêng, có tuyến đọc kiểm tra quyền thay vì công khai trực tiếp đường dẫn lưu trữ. Những thao tác có khả năng tác động đồng thời lên cùng địa điểm được kết hợp khóa bản ghi, giao dịch và mã phiên bản revision.

Các biện pháp trên là những kiểm soát đã triển khai ở mức đồ án. Môi trường hiện tại vẫn cần cấu hình HTTPS, thư điện tử thật, quản lý bí mật và giám sát khi đưa vào sử dụng thực tế. Đánh giá an toàn cần tiếp tục bằng kiểm tra độc lập, không chỉ dựa trên việc một số bộ kiểm thử đã đạt.''')

h1('CHƯƠNG 3  PHÂN TÍCH VÀ THIẾT KẾ HỆ THỐNG')
h2('3.1  Phân tích tác nhân và nhu cầu sử dụng')
paras('''Hệ thống có ba nhóm tác nhân: khách truy cập, thành viên và quản trị viên. Khách có thể xem bản đồ, lọc dữ liệu công khai và đọc thông tin địa điểm mà chưa cần đăng nhập. Thành viên có thêm các dữ liệu gắn với danh tính, gồm địa điểm đã lưu, đóng góp và ảnh đại diện. Quản trị viên sử dụng công cụ xử lý dữ liệu và quyết định nội dung nào được hiển thị.

Việc phân nhóm không tạo ra ba bản sao dữ liệu địa điểm. Các vai trò cùng làm việc trên dữ liệu chung nhưng đi qua những phạm vi truy vấn khác nhau. Ví dụ, API công khai chỉ trả địa điểm đủ điều kiện hiển thị, kể cả khi người đang xem là quản trị viên; trang quản trị có tuyến và kiểm tra quyền riêng để làm việc với dữ liệu ẩn hoặc chờ duyệt.''')
fig('usecases.png','Phân nhóm chức năng theo ba tác nhân')
h2('3.2  Yêu cầu chức năng')
table(['Mã','Nhóm yêu cầu','Nội dung cần đáp ứng'],[
('CN01','Tra cứu','Tìm tên hoặc địa chỉ; lọc loại tiện ích và phường; phân trang kết quả.'),('CN02','Bản đồ','Vẽ ghim theo loại, ranh giới màu, nhãn phường; liên kết danh sách và vị trí trên bản đồ.'),('CN03','Thông tin địa điểm','Xem tên, loại, địa chỉ, mô tả, ảnh và liên kết nguồn nếu có.'),('CN04','Xác thực','Đăng ký, đăng nhập, đăng xuất, yêu cầu và thực hiện đặt lại mật khẩu.'),('CN05','Đã lưu','Lưu, xem lại và bỏ lưu địa điểm theo tài khoản cá nhân.'),('CN06','Đóng góp','Gửi địa điểm với tối đa ba ảnh; theo dõi trạng thái và lý do từ chối.'),('CN07','Tài khoản','Xem thông tin và chỉnh ảnh đại diện với kéo, phóng, xoay và lưu.'),('CN08','Quản trị','Quản lý loại tiện ích, địa điểm, thùng rác, kiểm duyệt và trạng thái hoạt động tài khoản.'),('CN09','Nhập dữ liệu','Nhập bộ dữ liệu có nguồn, kiểm tra phạm vi và tránh nhập trùng.'),('CN10','Kiểm tra dữ liệu','Có công cụ chỉ đọc thống kê dữ liệu công khai và kiểm tra tính nhất quán CSDL.')],[1.6,3.5,10.9],caption='Danh sách yêu cầu chức năng')
h2('3.3  Yêu cầu phi chức năng')
paras('''Giao diện cần giữ luồng sử dụng rõ ràng: ba mục Khám phá, Đã lưu và Đóng góp nằm trên thanh điều hướng, mục đang mở có trạng thái nổi bật. Ở màn hình bản đồ, bộ lọc và kết quả được đặt cạnh vùng bản đồ để giảm thao tác cuộn trên máy tính. Màn hình nhỏ cần chuyển bố cục phù hợp và giữ khả năng truy cập biểu mẫu.

Dữ liệu do tài khoản tạo phải được phân tách theo người dùng. Máy chủ phải từ chối việc đọc đóng góp của tài khoản khác và không tin các trường phân quyền được gửi từ trình duyệt. Các tệp ảnh cần được kiểm tra định dạng, dung lượng và cách cấp quyền đọc.

Hệ thống cần dễ tái tạo trong môi trường phát triển thông qua Docker Compose, migration và các tệp phụ thuộc. Tuy nhiên, hiện chưa có số đo tải đồng thời, thời gian phản hồi ở quy mô lớn hoặc tỷ lệ sẵn sàng. Vì vậy, các chỉ tiêu hiệu năng này được xem là nội dung đánh giá tiếp theo, chưa gán giá trị đã đạt trong báo cáo.''')
h2('3.4  Đặc tả các ca sử dụng chính')
def uc(title,actor,pre,steps,alt,post):
    h3(title)
    table(['Thành phần','Đặc tả'],[('Tác nhân',actor),('Điều kiện trước',pre),('Luồng chính',steps),('Luồng thay thế',alt),('Kết quả',post)],[3.3,12.7])
uc('3.4.1  Tra cứu địa điểm','Khách hoặc người dùng đã đăng nhập.','Trang Khám phá đã tải và danh mục hoạt động đã được lấy về.','1. Chọn loại tiện ích, phường và nhập từ khóa nếu cần.\n2. Chọn Tìm địa điểm.\n3. Hệ thống kiểm tra tham số, truy vấn dữ liệu công khai và trả một trang kết quả.\n4. Danh sách và ghim được dựng từ cùng trang dữ liệu.','Chưa chọn loại: giao diện giữ trạng thái Trống và không hiện điểm. Không có kết quả: hiện thông báo phù hợp. Lỗi tải: cho phép thử lại.','Người dùng xem được các địa điểm đáp ứng bộ lọc trong phạm vi nghiên cứu.')
uc('3.4.2  Lưu và bỏ lưu địa điểm','Thành viên đang hoạt động.','Đã đăng nhập; địa điểm cần lưu đang đáp ứng điều kiện công khai.','1. Mở thông tin địa điểm và chọn Lưu địa điểm.\n2. Hệ thống thêm quan hệ người dùng và địa điểm nếu chưa có.\n3. Người dùng mở Đã lưu để xem lại.\n4. Khi chọn Bỏ lưu, hệ thống xóa quan hệ của chính tài khoản đó.','Chưa đăng nhập: chuyển đến đăng nhập. Địa điểm không còn công khai: không cho lưu mới hoặc không hiển thị trong danh sách công khai đã lưu.','Danh sách lưu thuộc riêng người dùng; thao tác lặp không tạo dòng trùng.')
uc('3.4.3  Gửi đóng góp mới','Thành viên đang hoạt động.','Đã đăng nhập; có loại tiện ích đang hoạt động để chọn.','1. Mở biểu mẫu đóng góp.\n2. Nhập tên, địa chỉ, loại, mô tả và chọn tọa độ trên bản đồ.\n3. Chọn tối đa ba ảnh nếu có.\n4. Gửi biểu mẫu.\n5. Máy chủ lưu địa điểm ở trạng thái pending, ẩn khỏi tra cứu và lưu ảnh vào kho riêng.','Dữ liệu sai hoặc ảnh vượt giới hạn: trả thông báo và giữ dữ liệu nhập phù hợp. Nếu lưu thất bại, giao dịch dữ liệu được hoàn tác và tệp mới được dọn.','Đóng góp xuất hiện trong danh sách của người gửi và chờ quản trị viên xem xét.')
uc('3.4.4  Duyệt hoặc từ chối đóng góp','Quản trị viên đang hoạt động.','Có đề xuất ở trạng thái pending; biểu mẫu mang revision còn hiệu lực.','1. Mở hàng đợi và xem thông tin, vị trí, ảnh.\n2. Chọn duyệt hoặc từ chối.\n3. Nếu từ chối, nhập lý do. Nếu duyệt, lựa chọn có công khai hay không.\n4. Hệ thống khóa bản ghi, kiểm tra phiên bản và cập nhật trạng thái cùng nhật ký trong giao dịch.','Đề xuất đã được xử lý hoặc revision cũ: yêu cầu tải lại. Danh mục bị tắt: không cho duyệt kèm công khai. Thiếu lý do từ chối: không lưu.','Lưu người duyệt, thời điểm, quyết định và lý do; dữ liệu công khai chỉ thay đổi khi đủ điều kiện.')
uc('3.4.5  Quản lý địa điểm','Quản trị viên đang hoạt động.','Truy cập được nhóm tuyến quản trị.','1. Tạo mới hoặc mở địa điểm cần sửa.\n2. Chọn danh mục, cập nhật thông tin và tọa độ.\n3. Lưu với kiểm tra dữ liệu và revision khi cập nhật.\n4. Có thể bật hoặc tắt công khai với địa điểm đã duyệt.\n5. Có thể chuyển vào thùng rác và khôi phục khi cần.','Không cho dùng phiên bản cũ để ghi đè thay đổi mới. Địa điểm chờ duyệt không tự được duyệt chỉ vì sửa nội dung.','Thông tin được cập nhật có kiểm soát; bản ghi khôi phục ở chế độ ẩn.')
uc('3.4.6  Thay ảnh đại diện','Thành viên đang hoạt động.','Đã đăng nhập và có ảnh JPEG, PNG hoặc WebP hợp lệ.','1. Chọn Thay đổi ảnh đại diện.\n2. Kéo, phóng to hoặc xoay trong cửa sổ chỉnh ảnh.\n3. Chọn Lưu ảnh đại diện.\n4. Máy chủ chuẩn hóa thành PNG 512 × 512, thay đường dẫn trong tài khoản và dọn ảnh cũ.','Hủy cửa sổ: không gửi ảnh. Tệp sai hoặc quá lớn: từ chối. Lỗi cập nhật CSDL: xóa tệp mới và giữ ảnh cũ.','Ảnh mới hiển thị trong trang Tài khoản và thanh điều hướng, còn được giữ sau khi tải lại trang.')
uc('3.4.7  Đặt lại mật khẩu','Chủ tài khoản đang hoạt động và chưa đăng nhập.','Có địa chỉ email của tài khoản; để nhận thư thật cần cấu hình hệ thống gửi thư.','1. Gửi yêu cầu quên mật khẩu.\n2. Hệ thống tạo liên kết cho email hợp lệ và trả thông báo chung.\n3. Người dùng mở liên kết, nhập mật khẩu mới và xác nhận.\n4. Máy chủ kiểm tra token, băm mật khẩu, thay remember_token và tăng auth_version.','Token sai, hết hạn, đã dùng hoặc không đúng email: không đổi mật khẩu. Tài khoản bị khóa không được đặt lại. Môi trường hiện tại lưu thư vào nhật ký.','Token được sử dụng một lần; người dùng đăng nhập lại bằng mật khẩu mới, các phiên cũ mất hiệu lực theo cơ chế kiểm tra phiên.')
h2('3.5  Quy tắc nghiệp vụ và trạng thái dữ liệu')
table(['Quy tắc','Cách áp dụng'],[
('Điều kiện công khai','Đã duyệt; bật is_public; chưa xóa mềm; loại tiện ích đang hoạt động; tọa độ nằm trong hợp bốn đa giác của phạm vi.'),('Quyền của người gửi','Chỉ được tạo và xem đóng góp của chính mình; không được tự đặt người gửi, người duyệt, vai trò hoặc trạng thái công khai.'),('Từ chối','Bắt buộc có lý do không rỗng; lưu người và thời gian xét duyệt cùng nhật ký.'),('Thùng rác','Xóa mềm địa điểm. Khôi phục giữ ẩn; quản trị viên kiểm tra trước khi bật lại.'),('Danh mục','Không xóa loại tiện ích còn địa điểm tham chiếu, kể cả địa điểm trong thùng rác. Có thể tắt hoạt động để ngừng hiển thị công khai.'),('Đã lưu','Mỗi cặp người dùng và địa điểm có tối đa một dòng. Bỏ lưu chỉ tác động quan hệ của tài khoản hiện tại.'),('Ảnh đóng góp','Tối đa 3 ảnh; JPEG, PNG hoặc WebP; tối đa 2 MB mỗi ảnh, cạnh không quá 6000 px.'),('Ảnh đại diện','Đầu vào tối đa 2 MB, kích thước từ 64 tới 4096 px mỗi chiều; chuẩn hóa thành PNG 512 × 512.'),('Khóa tài khoản','Không tự khóa bản thân và không làm mất quản trị viên hoạt động cuối cùng; thay đổi làm mất hiệu lực các phiên cũ.')],[4,12],caption='Các quy tắc nghiệp vụ chính')
fig('review-flow.png','Luồng xét duyệt và điều kiện công khai địa điểm')
paras('''Trạng thái duyệt và trạng thái hiển thị được quản lý riêng. Một địa điểm đã duyệt có thể vẫn được giữ ẩn; ngược lại, địa điểm chưa được duyệt không được phép công khai. Việc tách hai khái niệm này giúp quản trị viên có thời gian rà soát trước khi đưa thông tin lên trang tra cứu.

Gửi đóng góp hiện kiểm tra kinh độ và vĩ độ trong miền giá trị hợp lệ. Việc giới hạn kết quả công khai theo bốn phường được áp dụng trong truy vấn; không nên hiểu rằng mọi đề xuất ngoài khu vực đã bị chặn ngay lúc gửi. Trong bước xét duyệt, quản trị viên cần kiểm tra tọa độ thực tế và điều chỉnh các thông tin chưa phù hợp.''')
h2('3.6  Kiến trúc và trình tự xử lý')
fig('architecture.png','Các lớp xử lý và thành phần triển khai hiện tại')
paras('''Trình duyệt tải trang Blade và các tài nguyên đã biên dịch. Trang Khám phá gọi các API cùng ứng dụng để tải danh mục, danh sách và thông tin chi tiết. Những chức năng gắn với tài khoản và quản trị đi qua phiên đăng nhập. Trong ứng dụng Laravel, FormRequest kiểm tra dữ liệu, Controller điều phối, Service xử lý giao dịch và Model truy cập bảng tương ứng.

Container web kết nối với container MySQL qua mạng của Docker Compose. Tệp ảnh nằm trong thư mục lưu trữ của ứng dụng được gắn với mã nguồn trên máy phát triển. phpMyAdmin là công cụ hỗ trợ riêng, chỉ mở qua cấu hình tools khi cần. Các lớp phía máy chủ hiện dùng chung vòng đời ứng dụng Laravel; việc tách container cơ sở dữ liệu không đồng nghĩa mọi lớp nghiệp vụ đã được triển khai độc lập.''')
fig('search-sequence.png','Trình tự từ thao tác tìm kiếm tới danh sách và ghim')
paras('''API danh sách trả data kèm thông tin phân trang. JavaScript dựng danh sách và ghim từ cùng một tập kết quả, tránh việc danh sách thể hiện một nhóm điểm còn bản đồ vẽ nhóm khác. Ghim hiển thị theo trang dữ liệu đang tải; ở bộ dữ liệu lớn hơn cần đánh giá cách tải theo vùng nhìn hoặc gom cụm, thay vì khẳng định bản đồ hiện luôn chứa mọi điểm của toàn hệ thống.

Trong bộ lọc địa lý, hệ thống kiểm tra hộp bao trước rồi kiểm tra giao cắt đa giác. MySQL dùng ST_Intersects với hình học từ GeoJSON và điểm có thứ tự kinh độ, vĩ độ. Trong môi trường kiểm thử SQLite, hàm kiểm tra điểm trong đa giác được đăng ký để giữ logic phạm vi tương ứng. Đây là kiểm tra theo hình học thực tế, không chỉ dựa vào tên phường trong chuỗi địa chỉ.''')
h2('3.7  Thiết kế cơ sở dữ liệu')
h3('3.7.1  Tổng quan mô hình và quy ước đặt tên')
paras('''Cơ sở dữ liệu ứng dụng có tên ban_do_tien_ich. Tại mốc báo cáo, hệ thống có 14 bảng: 6 bảng nghiệp vụ và 8 bảng phục vụ nền tảng. Tên cơ sở dữ liệu và bảng dùng tiếng Việt không dấu để dễ theo dõi trên phpMyAdmin. Các cột giữ tên kỹ thuật theo mã nguồn Laravel; dữ liệu nội dung như tên địa điểm, địa chỉ và mô tả tiếp tục có dấu.

Mô hình chia dữ liệu thành các thực thể độc lập để giảm lặp. Tên loại tiện ích nằm trong bảng loại và được tham chiếu từ địa điểm; thông tin người dùng được tham chiếu bằng khóa; mỗi ảnh và mỗi lần duyệt có dòng riêng. Bảng địa điểm đã lưu biểu diễn quan hệ nhiều nhiều giữa người dùng và địa điểm. Các bản ghi nguồn nhập sử dụng cặp định danh nguồn riêng để nhận biết việc nhập lại.''')
fig('erd.png','Quan hệ chính của sáu bảng nghiệp vụ và các khóa tham chiếu')
h3('3.7.2  Bảng người dùng và loại tiện ích')
table(['Trường','Kiểu và ràng buộc','Ý nghĩa'],[
('id','BIGINT UNSIGNED, PK','Định danh người dùng.'),('name','VARCHAR(255)','Tên hiển thị.'),('email','VARCHAR(255), UNIQUE','Địa chỉ đăng nhập; được chuẩn hóa khi tiếp nhận yêu cầu.'),('password','VARCHAR(255)','Giá trị băm mật khẩu; không lưu mật khẩu thuần.'),('role','ENUM user hoặc admin','Vai trò trong hệ thống.'),('is_active','BOOLEAN','Cho phép hoặc khóa truy cập.'),('auth_version','Số nguyên không âm','Phiên bản dùng để vô hiệu hóa phiên xác thực cũ.'),('avatar_path','VARCHAR, có thể NULL','Đường dẫn nội bộ ảnh đại diện.'),('email_verified_at và remember_token','Có thể NULL','Thông tin kỹ thuật của mô hình xác thực.'),('created_at và updated_at','TIMESTAMP, có thể NULL','Thời gian tạo và cập nhật.')],[4.4,5,6.6],caption='Các trường của bảng nguoi_dung')
table(['Trường','Kiểu và ràng buộc','Ý nghĩa'],[
('id','BIGINT UNSIGNED, PK','Định danh loại tiện ích.'),('name','VARCHAR(100)','Tên hiển thị có dấu.'),('slug','VARCHAR(120), UNIQUE','Mã tra cứu của danh mục.'),('description','TEXT, có thể NULL','Mô tả loại tiện ích.'),('is_active','BOOLEAN','Danh mục có được sử dụng công khai hay không.'),('created_at và updated_at','TIMESTAMP','Thời gian tạo và cập nhật.')],[4.4,5,6.6],caption='Các trường của bảng loai_tien_ich')
paras('''Một số slug được giữ theo dữ liệu lịch sử dù tên hiển thị đã đổi, chẳng hạn dich-vu-cong-cong đang ứng với Cho thuê ô tô và diem-uong-nuoc đang ứng với Bãi đỗ xe. Việc giữ mã giúp tránh đứt liên kết khi đổi nhãn. Đây là lựa chọn tương thích hiện tại; có thể chuẩn hóa lại trong một migration riêng nếu đồng thời cập nhật các vị trí sử dụng.''')
h3('3.7.3  Bảng địa điểm')
table(['Trường hoặc nhóm','Kiểu và ràng buộc','Vai trò'],[
('id','BIGINT UNSIGNED, PK','Định danh địa điểm.'),('category_id','FK tới loai_tien_ich.id','Loại tiện ích; xóa danh mục bị hạn chế khi còn tham chiếu.'),('submitted_by','FK tới nguoi_dung.id','Tài khoản tạo hoặc nhập địa điểm.'),('name','VARCHAR(200)','Tên địa điểm.'),('address','VARCHAR(500)','Địa chỉ hiển thị.'),('description','TEXT, có thể NULL','Thông tin chi tiết và ghi chú độ tin cậy.'),('latitude và longitude','DECIMAL(9,6)','Vĩ độ và kinh độ; có kiểm tra miền giá trị.'),('status','ENUM pending, approved, rejected','Trạng thái duyệt.'),('is_public','BOOLEAN','Trạng thái hiển thị; chỉ được bật khi đã duyệt.'),('reviewed_by','FK tới nguoi_dung.id, NULL được','Người duyệt gần nhất.'),('reviewed_at','TIMESTAMP, NULL được','Thời điểm duyệt gần nhất.'),('rejection_reason','TEXT, NULL được','Bắt buộc không rỗng khi trạng thái rejected.'),('source_provider','VARCHAR(40), NULL được','Nguồn cung cấp bản ghi nhập.'),('source_id','VARCHAR(120), NULL được','Định danh trong nguồn; kết hợp provider có UNIQUE.'),('source_url','VARCHAR(1000), NULL được','Liên kết tới thông tin gốc.'),('source_imported_at','TIMESTAMP, NULL được','Thời gian nhập từ nguồn.'),('created_at, updated_at, deleted_at','TIMESTAMP, NULL được','Dấu thời gian và hỗ trợ xóa mềm.')],[4.4,5,6.6],caption='Các trường của bảng dia_diem')
h3('3.7.4  Bảng ảnh và nhật ký duyệt')
table(['Bảng','Trường','Thiết kế'],[
('anh_dia_diem','id; place_id','Khóa chính; khóa ngoại tới dia_diem, hạn chế xóa bản ghi cha còn ảnh.'),('anh_dia_diem','path; mime_type','Đường dẫn không trùng; loại nội dung JPEG, PNG hoặc WebP.'),('anh_dia_diem','size; sort_order','Dung lượng từ 1 tới 2.097.152 byte; thứ tự từ 0 tới 2.'),('anh_dia_diem','created_at; updated_at','Thời gian lưu và cập nhật ảnh.'),('nhat_ky_duyet','id; place_id; reviewed_by','Định danh lần duyệt, địa điểm và quản trị viên xử lý.'),('nhat_ky_duyet','decision; reason','Quyết định approved hoặc rejected; từ chối cần lý do không rỗng.'),('nhat_ky_duyet','created_at','Thời điểm tạo nhật ký.')],[3.7,4.8,7.5],caption='Thiết kế bảng ảnh và nhật ký kiểm duyệt')
paras('''Khóa duy nhất trên cặp place_id và sort_order ngăn hai ảnh của cùng địa điểm dùng một vị trí. Hệ thống đã bỏ chỉ mục thường trùng với tiền tố khóa duy nhất này trong migration đổi tên bảng, vì giữ cả hai không đem lại lợi ích cho cùng cách truy cập. Nhật ký xét duyệt tách khỏi thông tin hiện thời của địa điểm để lưu dấu vết xử lý.''')
h3('3.7.5  Bảng địa điểm đã lưu và bảng kỹ thuật')
table(['Trường','Thiết kế'],[
('user_id','Khóa ngoại tới nguoi_dung; cùng place_id tạo khóa chính ghép.'),('place_id','Khóa ngoại tới dia_diem; cùng user_id ngăn lưu trùng một địa điểm.'),('created_at','Thời gian lưu, mặc định thời điểm hiện tại.'),('Quy tắc xóa','CASCADE khi bản ghi cha bị xóa vật lý; xóa mềm địa điểm không phải xóa vật lý dòng quan hệ.')],[4.2,11.8],caption='Thiết kế bảng dia_diem_da_luu')
table(['Tên bảng kỹ thuật','Tên tương ứng của Laravel','Mục đích'],[
('phien_dang_nhap','sessions','Lưu phiên, tài khoản liên quan, payload và thời gian hoạt động.'),('ma_dat_lai_mat_khau','password_reset_tokens','Lưu token đặt lại mật khẩu ở dạng băm và thời điểm tạo.'),('bo_nho_dem','cache','Lưu giá trị bộ nhớ đệm và thời hạn.'),('khoa_bo_nho_dem','cache_locks','Khóa bộ nhớ đệm và chủ sở hữu khóa.'),('cong_viec','jobs','Dữ liệu công việc trong hàng đợi khi dùng database driver.'),('lo_cong_viec','job_batches','Thông tin các lô công việc.'),('cong_viec_loi','failed_jobs','Dữ liệu công việc thất bại.'),('lich_su_cap_nhat','migrations','Ghi migration và lô đã áp dụng.')],[4.7,4.7,6.6],caption='Tám bảng kỹ thuật được đặt tên tiếng Việt không dấu')
paras('''Đổi tên bảng kỹ thuật cần đi kèm cấu hình tương ứng của session, cache, queue, password broker và kho migration. Chỉ đổi nhãn trong công cụ quản trị dữ liệu sẽ làm ứng dụng mất khả năng tìm bảng. Việc tồn tại các bảng hàng đợi không có nghĩa hệ thống hiện đã vận hành worker xử lý thư; tính năng gửi thư thật và cấu hình vận hành còn cần hoàn thiện.''')
h3('3.7.6  Ràng buộc và hướng tối ưu đã áp dụng')
table(['Thành phần','Biện pháp đang có','Tác dụng và giới hạn'],[
('Toàn vẹn tham chiếu','Khóa ngoại giữa người dùng, danh mục, địa điểm, ảnh và nhật ký.','Giảm bản ghi mồ côi; đa số quan hệ nghiệp vụ dùng RESTRICT để tránh mất dữ liệu liên quan.'),('Truy vấn công khai','Chỉ mục status, is_public, deleted_at, category_id.','Phù hợp nhóm điều kiện công khai; vẫn cần đo EXPLAIN khi khối lượng dữ liệu tăng.'),('Đóng góp theo tài khoản','Chỉ mục submitted_by, status.','Hỗ trợ giới hạn dữ liệu theo người gửi và trạng thái.'),('Tránh trùng','UNIQUE email; slug; path; place_id/sort_order; source_provider/source_id; khóa ghép đã lưu.','Chặn các kiểu trùng đã xác định; không tự bảo đảm hai nguồn khác nhau không mô tả cùng cơ sở.'),('Dữ liệu hợp lệ','CHECK kinh vĩ độ, quan hệ công khai và trạng thái, lý do từ chối, MIME/dung lượng/thứ tự ảnh.','Kiểm tra ở cả tầng ứng dụng và MySQL.'),('Lọc địa lý','Hộp bao trước; kiểm tra đa giác sau.','Đúng phạm vi hơn so với chỉ lọc chuỗi địa chỉ; hiện dùng hai cột tọa độ, chưa có chỉ mục không gian.'),('Tải quan hệ','Eager loading category và quan hệ cần dùng; chọn trường cho API danh sách.','Giảm dữ liệu trả và truy vấn lặp; chưa có báo cáo định lượng hiệu năng.')],[3.2,5.4,7.4],caption='Các biện pháp tổ chức và tối ưu dữ liệu đã triển khai')
paras('''Những thay đổi trên nhằm làm cấu trúc rõ ràng và phù hợp với truy vấn hiện có, không phải bằng chứng thời gian đáp ứng đã tăng một tỷ lệ cụ thể. Việc tối ưu tiếp theo cần dựa trên số liệu thực: kế hoạch truy vấn, thời gian phản hồi, dung lượng bảng, tần suất truy cập và điều kiện máy chủ. Với 28 địa điểm công khai, bộ dữ liệu hiện tại chưa đại diện cho bài toán nhiều nghìn hoặc nhiều triệu địa điểm.''')
h2('3.8  Thiết kế giao diện và thông điệp trạng thái')
paras('''StartMap dùng nền sáng và màu xanh lá, ba mục điều hướng có biểu tượng và trạng thái đang chọn. Trang Khám phá đặt bộ lọc cạnh bản đồ có chú giải phường và hộp chi tiết. Trống biểu thị chưa chọn. Các trang hiển thị trạng thái tải, rỗng, lỗi hoặc duyệt phù hợp.''')

h1('CHƯƠNG 4  XÂY DỰNG VÀ TRIỂN KHAI STARTMAP')
h2('4.1  Môi trường triển khai và tổ chức mã nguồn')
paras('''Môi trường phát triển được định nghĩa trong tệp compose.yaml ở thư mục gốc. Dịch vụ web chạy Apache với PHP, gắn mã nguồn Laravel tại /var/www/html. Dịch vụ db dùng MySQL 8.4 và lưu dữ liệu trong volume của Docker. Dịch vụ phpMyAdmin nằm trong profile tools để phục vụ quản lý cơ sở dữ liệu khi cần.

Ứng dụng được truy cập tại http://127.0.0.1:8080, còn phpMyAdmin tại http://127.0.0.1:8081 khi dịch vụ này được khởi động. Các cổng được gắn với địa chỉ loopback của máy phát triển; đây là cấu hình chạy cục bộ, chưa phải minh chứng đã triển khai website công khai trên Internet.''')
table(['Vị trí trong dự án','Nội dung'],[
('routes/web.php','Tuyến trang công khai, API cùng ứng dụng, xác thực, tài khoản, đóng góp và quản trị.'),('app/Http/Controllers','Tiếp nhận yêu cầu, gọi truy vấn hoặc Service, trả View, JSON và chuyển hướng.'),('app/Http/Requests','Kiểm tra dữ liệu đăng nhập, đăng ký, đặt lại mật khẩu, ảnh, đóng góp và biểu mẫu quản trị.'),('app/Models','User, Category, Place, PlaceImage, ModerationLog và các quan hệ.'),('app/Services','Nghiệp vụ gửi và duyệt đề xuất, quản lý danh mục, địa điểm, tài khoản và kiểm tra CSDL.'),('app/Support','Phạm vi địa lý, mã phiên bản cập nhật bản ghi.'),('resources/views','Giao diện Blade theo trang và thành phần dùng chung.'),('resources/js/pages','Các mô-đun explore, saved, contributions, proposals, account, auth và admin.'),('database/migrations và seeders','Thay đổi cấu trúc theo phiên bản và dữ liệu khởi tạo hoặc chuẩn hóa để nhập.'),('tests/Feature','Các nhóm kiểm thử chức năng; dùng fixture và SQLite tạm thay vì dữ liệu trình diễn.')],[5.3,10.7],caption='Tổ chức các phần chính của mã nguồn')
h2('4.2  Thu thập dữ liệu và lớp ranh giới')
paras('''Tệp tra-vinh-wards-boundaries.json lưu bốn đa giác phường cùng nguồn Vietnamese Provinces Database [7]. Metadata của tệp ghi mã phiên bản nguồn 8b78ba5118715e1fa81769286724db79346abf52, ngày lấy 16/11/2026, liên kết bản đồ tham chiếu và căn cứ đơn vị hành chính. Tệp giấy phép nguồn được giữ cùng tài nguyên trong dự án.

Dữ liệu địa điểm được chuẩn hóa vào tra-vinh-places-20261116.json [9], gồm tên, địa chỉ, loại, tọa độ, nguồn cung cấp, định danh và URL. Bộ ứng viên có 23 dòng; lần nhập bổ sung đã thêm 22 dòng và bỏ qua một trường hợp trùng. Dữ liệu trước đó được giữ lại để không ghi đè các địa điểm đã được chỉnh sửa thủ công.

Quá trình thu thập sử dụng OpenStreetMap và một số danh bạ địa điểm có lưu liên kết trong dữ liệu. Đây là dữ liệu tham khảo tại thời điểm thu thập; không xem toàn bộ danh bạ là nguồn xác nhận trực tiếp từ đơn vị kinh doanh. Những điểm đại diện khuôn viên được mô tả là vị trí đại diện, không khẳng định là cổng vào. Địa chỉ thiếu số nhà hoặc tên đường được ghi chú thay vì tự bổ sung thông tin chưa có căn cứ.''')
fig('import-flow.png','Quy trình chuẩn hóa và nhập bộ địa điểm có nguồn')
paras('''Lệnh nhập mặc định chạy kiểm tra thử; chỉ áp dụng khi có lựa chọn --apply. Trước khi ghi dữ liệu, lệnh kiểm tra danh mục, định dạng và phạm vi đa giác. Cặp source_provider và source_id cùng kiểm tra trùng gần vị trí giúp hạn chế nhập lặp. Dữ liệu được ghi trong giao dịch với tài khoản quản trị viên và thông tin nhật ký phù hợp.

Tại thời điểm lập báo cáo, cơ sở dữ liệu có 29 địa điểm chưa xóa, 28 điểm đáp ứng điều kiện công khai và 1 điểm trong thùng rác. Không có đề xuất đang chờ. Trong 28 điểm công khai, có 22 bản ghi vừa nhập từ nguồn tham khảo, 1 bản ghi nhập tay Khu ATM ĐHTV và 5 bản ghi thử nghiệm. Số lượng trong bảng dưới là kết quả hiện có của ứng dụng, không phải tổng số cơ sở thực tế. Cần ẩn dữ liệu thử trước khi công bố sản phẩm dùng chính thức.''')
evidence=json.loads((W/'browser-evidence.json').read_text(encoding='utf-8'))
ordered=['Khách sạn','ATM','Cho thuê ô tô','Rửa xe ô tô','Trạm sạc','Trạm xăng','Bệnh viện','Bãi đỗ xe','Hiệu thuốc']
demo={'Trạm xăng':1,'Bệnh viện':1,'Hiệu thuốc':1,'Trạm sạc':1,'Rửa xe ô tô':1}
table(['Vị trí','Loại tiện ích','Tổng công khai','Trong đó thử nghiệm'],[(str(i+2),name,str(evidence['counts'][name]),str(demo.get(name,0))) for i,name in enumerate(ordered)]+[('','Tổng cộng','28','5')],[1.8,6.6,3.8,3.8],caption='Số điểm công khai theo loại và phần dữ liệu thử nghiệm')
h2('4.3  Trang Khám phá và thông tin địa điểm')
paras('''Trang Khám phá đã chuyển từ khối giới thiệu lớn sang không gian làm việc tập trung vào bản đồ. Khối tiêu đề ngắn thể hiện tên khu vực và nhãn bốn phường. Bộ lọc gồm từ khóa, khu vực và loại tiện ích, kèm nút tìm kiếm và đặt lại. Mục Trống được giữ ở đầu danh sách để diễn tả trạng thái chưa chọn; khi đó giao diện không hiển thị điểm tiện ích.

Khi chọn ATM và tìm kiếm trong toàn bộ bốn phường, dữ liệu hiện tại trả hai địa điểm. Mỗi điểm dùng biểu tượng ATM trên bản đồ và trong danh sách. Ranh giới phường có màu riêng và chú giải. Khung viền đen của thao tác focus trước đây đã được loại khỏi lớp hiển thị để tránh gây cảm giác có thêm một đường bao hành chính.''')
fig('explore-atm.png','Trang Khám phá với bộ lọc ATM và hai điểm công khai')
paras('''Người dùng chọn tên địa điểm để định vị ghim hoặc mở thông tin chi tiết. Hộp thoại chi tiết tải dữ liệu mới từ API, có trạng thái đang tải, lỗi và nút thử lại. Nội dung có thể gồm mô tả, ảnh và nguồn. Trong phiên đã đăng nhập, người dùng có thao tác lưu địa điểm. Với quản trị viên, giao diện bổ sung các thao tác sửa hoặc chuyển vào thùng rác; máy chủ vẫn kiểm tra quyền riêng cho từng yêu cầu.

API danh sách chỉ lấy các trường cần cho bản đồ và thẻ kết quả; API chi tiết lấy thêm nội dung và ảnh được phép xem. Từ khóa tìm kiếm áp dụng lên tên hoặc địa chỉ, xử lý %, _ và ! như ký tự thông thường. Tham số số lượng mỗi trang tối đa là 50; kết quả có thông tin phân trang. Việc xóa một điểm trên giao diện quản trị được phản ánh bằng tải lại dữ liệu thay vì giữ ghim cũ.''')
h2('4.4  Trang Đã lưu')
paras('''Trang Đã lưu là không gian riêng cho từng tài khoản. Khi có dữ liệu, các thẻ địa điểm thể hiện biểu tượng loại, tên, địa chỉ, ngày lưu và các thao tác xem lại hoặc bỏ lưu. Bố cục dùng hai cột trên màn hình phù hợp và chuyển về một cột ở màn hình nhỏ. Thông tin mô tả dài có thể thu gọn để tránh làm thẻ chiếm quá nhiều diện tích.

Khi tài khoản chưa có địa điểm đã lưu, trang hiển thị trạng thái rỗng với hướng dẫn quay lại Khám phá. Ảnh minh họa dưới đây là trạng thái thật của tài khoản dùng để chụp báo cáo, không phải lỗi tải dữ liệu. Chức năng ghi và bỏ lưu được xử lý bằng các tuyến POST và DELETE, liên kết với bảng dia_diem_da_luu.''')
fig('saved.png','Trang Đã lưu khi tài khoản chưa có địa điểm trong danh sách')
paras('''Danh sách chỉ lấy quan hệ của người đang đăng nhập và áp dụng lại điều kiện công khai. Như vậy, một địa điểm đã lưu trước đây nhưng sau đó bị ẩn hoặc xóa mềm sẽ không tiếp tục lộ thông tin qua trang này. Cặp khóa người dùng và địa điểm ngăn lưu lặp; thao tác bỏ lưu chỉ xóa quan hệ của tài khoản hiện tại.''')
h2('4.5  Trang Đóng góp và biểu mẫu gửi địa điểm')
paras('''Trang Đóng góp thay cho cách gọi Đề xuất của tôi trên thanh điều hướng. Phần đầu tổng hợp số đóng góp của chính tài khoản theo các trạng thái đã duyệt, chờ duyệt và từ chối. Danh sách có bộ lọc trạng thái, tìm theo tên và lựa chọn sắp xếp mới nhất hoặc cũ nhất. Số đếm thống kê được tính theo dữ liệu của người gửi, không lấy từ kết quả tìm kiếm của tài khoản khác.

Mỗi dòng thể hiện loại tiện ích bằng biểu tượng, tên, địa chỉ, trạng thái và ngày tạo; người dùng có thể mở chi tiết để xem ảnh, lịch sử và lý do từ chối. Bộ lọc được giữ khi chuyển trang. Các khối hướng dẫn và mẹo ở cột phải đã được bỏ theo thiết kế điều chỉnh, tập trung diện tích cho công việc quản lý đóng góp.''')
fig('contributions.png','Phần đầu trang Đóng góp của tài khoản quản trị dùng để minh họa')
paras('''Các điểm do tài khoản quản trị tạo hoặc nhập vẫn có submitted_by, nên có thể xuất hiện trong danh sách đóng góp của tài khoản đó. Vì vậy, số lượng trong ảnh chụp không được diễn giải thành số người dùng bên ngoài đã tham gia đóng góp. Bản ghi đã duyệt cũng chưa đồng nghĩa được công khai nếu không thỏa các điều kiện hiển thị khác.''')
fig('proposal-form.png','Phần đầu biểu mẫu đóng góp và vùng chọn tọa độ')
paras('''Biểu mẫu gửi mới yêu cầu tên, địa chỉ, danh mục hoạt động và tọa độ. Người dùng chọn vị trí qua bản đồ, bổ sung mô tả và tối đa ba ảnh. Sau khi gửi thành công, địa điểm được tạo ở trạng thái chờ duyệt, chưa xuất hiện ở API công khai. Các trường như người gửi, người duyệt, vai trò hoặc trạng thái công khai bị cấm trong dữ liệu do thành viên tự gửi.

Trong quá trình lưu, hệ thống kiểm tra lại danh mục, lưu từng tệp bằng tên ngẫu nhiên và ghi thông tin ảnh vào bảng liên quan. Nếu xảy ra lỗi sau khi đã ghi một phần, giao dịch cơ sở dữ liệu được hoàn tác và danh sách tệp vừa tạo được dọn. Hiện chưa có tuyến để thành viên sửa và gửi lại đề xuất đã bị từ chối; đây là chức năng có thể bổ sung sau.''')
h2('4.6  Khu vực quản trị')
h3('4.6.1  Trang tổng quan và quản lý địa điểm')
paras('''Khu vực quản trị được bảo vệ bởi middleware đăng nhập và quyền admin. Trang tổng quan có các chỉ số địa điểm đang quản lý, điểm công khai, loại tiện ích và thùng rác. Những chỉ số này hỗ trợ kiểm tra trạng thái dữ liệu, không phải bảng thống kê truy cập người dùng hoặc doanh thu.

Trang quản lý địa điểm cho phép tìm theo tên hoặc địa chỉ, lọc loại và trạng thái, mở biểu mẫu thêm hoặc sửa, bật tắt công khai và truy cập thùng rác. Các thao tác cập nhật mang mã revision để phát hiện biểu mẫu cũ. Cách này giảm nguy cơ một quản trị viên ghi đè dữ liệu mới được thay đổi từ cửa sổ khác.''')
fig('admin-dashboard.png','Trang tổng quan quản trị StartMap')
fig('admin-places.png','Danh sách quản lý địa điểm và các điều kiện lọc')
paras('''Địa điểm do quản trị viên trực tiếp tạo được ghi nhận đã duyệt theo xử lý của Service. Tuy nhiên, sửa nội dung một đề xuất đang chờ hoặc đã từ chối không tự biến đề xuất đó thành đã duyệt. Thao tác xét duyệt đi qua khu vực riêng. Xóa địa điểm là xóa mềm; khôi phục đưa bản ghi về chế độ ẩn để kiểm tra lại.

Chức năng quản lý ảnh trong phạm vi hiện tại gắn với ảnh đóng góp và quyền đọc tệp. Báo cáo không xem hệ thống đã có một phân hệ độc lập cho quản trị viên tải lên, thay thế và sắp xếp ảnh ở mọi biểu mẫu địa điểm, vì chưa có đủ luồng giao diện và tuyến tương ứng để xác nhận điều đó.''')
h3('4.6.2  Loại tiện ích và kiểm duyệt')
paras('''Quản trị viên có thể thêm, sửa, bật hoặc tắt danh mục. Khi danh mục bị tắt, các điểm liên quan không tiếp tục xuất hiện trong truy vấn công khai. Thao tác xóa danh mục bị chặn nếu vẫn còn địa điểm tham chiếu, bao gồm các điểm đang trong thùng rác. Các nhãn loại tiện ích được hiển thị theo yêu cầu hiện tại, còn một số slug lịch sử được giữ để tương thích.

Hàng đợi kiểm duyệt dành cho đề xuất cần xử lý. Khi duyệt, quản trị viên lựa chọn trạng thái công khai; khi từ chối phải có lý do. Service khóa bản ghi, kiểm tra revision và trạng thái pending, sau đó cập nhật thông tin xét duyệt và tạo nhật ký trong cùng một giao dịch. Các đề xuất đã xử lý không được duyệt lặp bằng biểu mẫu cũ.''')
fig('admin-categories.png','Giao diện quản lý loại tiện ích')
h3('4.6.3  Trạng thái tài khoản')
paras('''Phần quản lý tài khoản có tìm theo tên hoặc email, lọc vai trò và trạng thái hoạt động, khóa hoặc mở khóa tài khoản. Service kiểm tra lại người thao tác, giữ ít nhất một quản trị viên đang hoạt động và không cho người quản trị tự khóa chính phiên đang dùng. Khi đổi trạng thái, auth_version tăng và remember_token được thay mới để thu hồi quyền của các phiên cũ.

Phân hệ hiện tại chưa cung cấp giao diện thay đổi vai trò, email hoặc mật khẩu tùy ý của người dùng khác. Không nên xem nút khóa tài khoản là chức năng chỉnh sửa toàn bộ hồ sơ. Vai trò quản trị được tạo bằng lệnh chuyên dụng theo quy trình của dự án.''')
h2('4.7  Đăng ký và đăng nhập')
paras('''Các trang xác thực sử dụng cùng ngôn ngữ thiết kế: minh họa bản đồ tiện ích nền xanh nhạt ở một bên và biểu mẫu rõ ràng ở bên còn lại. Minh họa chỉ phục vụ nhận diện, không thể hiện vị trí địa lý thực. Thanh đầu trang giữ thương hiệu và điều hướng chung; các liên kết Khám phá bản đồ ở phần cuối khối minh họa đã được bỏ trên trang đăng nhập, đăng ký và quên mật khẩu theo điều chỉnh giao diện.

Đăng ký yêu cầu tên, email hợp lệ, mật khẩu ít nhất tám ký tự và xác nhận trùng nhau. Mật khẩu chỉ gồm số được chấp nhận; không có quy tắc bắt buộc phải chứa chữ cái. Hệ thống vẫn có giới hạn kỹ thuật về độ dài theo byte của cơ chế băm và chặn dữ liệu không hợp lệ. Vai trò tài khoản tạo từ đăng ký luôn là người dùng thông thường.''')
fig('login.png','Giao diện đăng nhập hiện tại của StartMap')
fig('register.png','Giao diện đăng ký và xác nhận mật khẩu')
paras('''Khi đăng nhập thành công, phiên được tái tạo để hạn chế việc sử dụng lại mã phiên trước đó. Trường hợp email hoặc mật khẩu không đúng trả thông báo chung, không chỉ rõ thành phần nào bị sai. Các tuyến gửi biểu mẫu có giới hạn tần suất; giao diện có nút hiện hoặc ẩn mật khẩu và trạng thái đang gửi để giảm thao tác lặp.

Tài khoản bị khóa không được tiếp tục dùng chức năng đã bảo vệ. Middleware đối chiếu trạng thái hoạt động và phiên bản xác thực, hủy phiên không còn hợp lệ. Các chức năng lưu địa điểm và gửi đề xuất chỉ có sau khi xác thực, trong khi tra cứu dữ liệu công khai vẫn mở cho khách.''')
h2('4.8  Quên mật khẩu và khôi phục truy cập')
paras('''Luồng đặt lại mật khẩu sử dụng password broker của Laravel [8]. Trang quên mật khẩu nhận email và trả thông báo tiếp nhận chung cho mọi email, giảm khả năng suy đoán tài khoản tồn tại hay không. Với tài khoản đang hoạt động, hệ thống tạo token có thời hạn; token lưu trong cơ sở dữ liệu ở dạng băm.

Liên kết được tạo theo APP_URL của ứng dụng thay vì tin vào Host do yêu cầu gửi lên. Người dùng mở liên kết, nhập mật khẩu mới và xác nhận. Khi hợp lệ, máy chủ băm mật khẩu mới, thay remember_token, tăng auth_version và tiêu thụ token. Liên kết sai, hết hạn, đã dùng hoặc không đúng email sẽ không đổi được mật khẩu. Cấu hình hiện tại đặt thời hạn token 60 phút và khoảng chờ tạo lại 60 giây.''')
fig('forgot.png','Trang yêu cầu liên kết đặt lại mật khẩu và thông báo môi trường cục bộ')
paras('''Môi trường phát triển hiện dùng MAIL_MAILER=log. Thông báo thư đã được tạo bằng tiếng Việt và lưu vào nhật ký ứng dụng, nhưng chưa gửi đến hộp thư thật. Điều đó cho phép kiểm tra luồng xử lý trong môi trường phát triển; để người dùng nhận email bình thường cần cấu hình dịch vụ SMTP hoặc dịch vụ gửi thư phù hợp, rồi kiểm thử khả năng gửi và nhận từ đầu đến cuối.

Quên mật khẩu khác với đổi mật khẩu khi đã đăng nhập. Chức năng khôi phục truy cập đã có xử lý; các biểu mẫu đổi email và mật khẩu trong trang Tài khoản hiện vẫn chỉ là phần giao diện với nút lưu chưa bật. Báo cáo giữ phân biệt này để phản ánh đúng mức độ hoàn thành.''')
h2('4.9  Trang Tài khoản và công cụ chỉnh ảnh đại diện')
paras('''Trên thanh điều hướng, tài khoản hiển thị bằng ảnh đại diện hoặc ký tự đầu của tên khi chưa có ảnh. Nhấn avatar mở trang Tài khoản với thông tin cá nhân, thao tác thay ảnh, các vùng email, mật khẩu và nút đăng xuất. Ảnh được lấy qua tuyến của người đang đăng nhập, không công khai trực tiếp đường dẫn lưu trữ.

Khi chọn ảnh mới, cửa sổ chỉnh ảnh cho phép kéo vị trí, dùng phím mũi tên, phóng to, xoay bằng thanh trượt hoặc theo góc 90 độ, đặt lại, hủy và lưu. Phần xem trước dùng canvas vuông 512 px và mặt nạ tròn phù hợp với avatar trên giao diện. Chỉ khi người dùng nhấn lưu, trình duyệt mới xuất ảnh và gửi đến máy chủ.''')
fig('avatar-editor.png','Cửa sổ kéo cắt phóng to xoay và lưu ảnh đại diện',width=9.5)
paras('''Máy chủ kiểm tra tệp độc lập với phần xem trước, giải mã và chuẩn hóa thành PNG 512 × 512. Tệp được đặt tên bằng UUID trong kho riêng; cập nhật đường dẫn bằng giao dịch có khóa tài khoản. Nếu cập nhật thất bại, tệp mới được xóa và đường dẫn ảnh cũ được giữ. Khi cập nhật thành công, ảnh cũ được dọn và cả avatar đầu trang lẫn phần hồ sơ được làm mới.

Hai vùng thay email và thay mật khẩu hiện có trường nhập nhưng nút lưu bị vô hiệu hóa; chưa có tuyến cập nhật tương ứng. Đây là phần cần hoàn thiện trước khi xem trang cài đặt tài khoản đã đủ chức năng. Nút đăng xuất đã có xử lý máy chủ và hủy phiên theo luồng xác thực của ứng dụng.''')
h2('4.10  Các tuyến xử lý tiêu biểu')
table(['Phương thức và đường dẫn','Mục đích và quyền'],[
('GET /api/categories','Đọc loại tiện ích hoạt động; công khai.'),('GET /api/places','Đọc danh sách điểm công khai có lọc và phân trang.'),('GET /api/places/{id}','Đọc chi tiết điểm đáp ứng điều kiện công khai.'),('POST /register và /login','Tạo tài khoản hoặc xác thực; dành cho khách, có giới hạn tần suất.'),('POST /forgot-password','Yêu cầu liên kết khôi phục; trả thông báo chung.'),('POST /reset-password','Đặt mật khẩu mới với token hợp lệ.'),('GET /saved','Danh sách đã lưu của tài khoản hiện tại.'),('POST hoặc DELETE /saved/{id}','Lưu hoặc bỏ lưu theo phiên người dùng.'),('GET /my-proposals','Lọc và xem đóng góp của chính tài khoản.'),('POST /proposals','Gửi đóng góp mới với tệp ảnh tùy chọn.'),('GET hoặc POST /account/avatar','Đọc hoặc thay ảnh đại diện của người hiện tại.'),('POST /admin/reviews/{id}','Duyệt hoặc từ chối; cần quyền admin.'),('PATCH /admin/places/{id}/visibility','Bật hoặc tắt công khai với điều kiện hợp lệ.'),('PATCH /admin/places/{id}/restore','Khôi phục địa điểm xóa mềm ở chế độ ẩn.'),('PATCH /admin/accounts/{id}','Khóa hoặc mở khóa tài khoản; có các điều kiện bảo vệ.'),('POST /logout','Đăng xuất khỏi phiên đã xác thực.')],[7.5,8.5],caption='Một số tuyến trong ứng dụng hiện tại')

h1('CHƯƠNG 5  KIỂM THỬ VÀ ĐÁNH GIÁ KẾT QUẢ')
h2('5.1  Mục tiêu và môi trường kiểm thử')
paras('''Kiểm thử tập trung vào tính đúng của nghiệp vụ, phân quyền và khả năng xử lý trường hợp không hợp lệ. Các nội dung quan trọng gồm điều kiện công khai, quyền sở hữu dữ liệu, việc gửi trường giả mạo, ảnh không hợp lệ, cập nhật đồng thời và thu hồi phiên. Giao diện được quan sát qua trình duyệt của môi trường phát triển để kiểm tra việc tải trang và tài nguyên.

Năm cấu hình PHPUnit chuyên biệt được chạy lần lượt: auth, admin, accounts, places và proposals. Các cấu hình dùng SQLite :memory:, bộ nhớ đệm và phiên tạm, cùng các biện pháp chặn chạy nhầm vào MySQL đang chứa dữ liệu trình diễn. Một số bài kiểm thử dùng fixture tương thích SQLite; do đó kết quả này cần được đọc cùng kiểm tra riêng trên MySQL đối với các ràng buộc đặc thù.

Báo cáo ghi số liệu của lần chạy phục vụ biên soạn ngày 16/11/2026. Không có phép đo tỷ lệ bao phủ mã nguồn, thử tải nhiều người dùng đồng thời hoặc chứng nhận an toàn độc lập. Việc không xuất hiện lỗi JavaScript trong các trang đã chụp cũng không đồng nghĩa mọi hành vi trên mọi thiết bị đều đã được kiểm thử.''')
h2('5.2  Kết quả các bộ kiểm thử tự động')
table(['Bộ kiểm thử','Số bài','Số assertion','Kết quả'],[
('Xác thực và ảnh đại diện','49','277','49 đạt'),('Quản trị và nhập dữ liệu','40','245','39 đạt, 1 chưa đạt'),('Quản lý tài khoản','41','210','41 đạt'),('Địa điểm công khai','26','141','26 đạt'),('Đóng góp và kiểm duyệt','46','334','46 đạt'),('Tổng số bài đã chạy','202','1.207','201 đạt, 1 chưa đạt')],[6.5,2.2,3,4.3],caption='Kết quả PHPUnit trong lần kiểm tra lập báo cáo')
paras('''Bài chưa đạt kiểm tra việc chỉ hiện thao tác quản lý trên trang Khám phá đối với admin, nằm trong AdminManagementTest. Bài này vẫn yêu cầu chuỗi “Quản lý tất cả địa điểm”, trong khi giao diện mới hiển thị “Quản lý địa điểm”. Điểm không khớp quan sát được thuộc nội dung văn bản. Cần cập nhật kỳ vọng và chạy lại trước khi kết luận toàn bộ nhóm quản trị đạt.

Lần biên soạn báo cáo chỉ đọc và xác minh hiện trạng, không sửa mã nguồn để làm thay đổi kết quả kiểm thử. Vì vậy, kết quả thất bại trên được giữ trong bảng thay vì gộp thành trạng thái tất cả đều đạt. Các bộ kiểm thử còn lại hoàn thành không có bài thất bại trong lần chạy này.''')
h2('5.3  Các nhóm tình huống đã được kiểm tra')
table(['Mã','Tình huống tiêu biểu','Kết quả cần bảo đảm và bằng chứng'],[
('KT01','Đăng ký và đăng nhập','Email chuẩn hóa, mật khẩu số đủ 8 ký tự được chấp nhận, xác nhận không trùng bị từ chối; có bài kiểm thử trong nhóm Auth.'),('KT02','Giả mạo trường đặc quyền','Người dùng không tự nâng vai trò hoặc tự duyệt, công khai địa điểm; nhóm Auth, Admin và Proposals có kiểm tra tương ứng.'),('KT03','Khôi phục mật khẩu','Token có băm, hết hạn, dùng một lần, gắn email; tài khoản khóa không được khôi phục; nhóm PasswordResetTest đạt.'),('KT04','Ảnh đại diện','Chặn tệp sai, kiểm tra giới hạn, chuẩn hóa ảnh, thay đường dẫn và giữ dữ liệu khi lỗi; nhóm AvatarTest đạt.'),('KT05','API công khai','Không lộ dữ liệu pending, hidden, deleted hoặc ngoài phạm vi; lọc và phân trang được kiểm tra trong PublicPlaces.'),('KT06','Ảnh đóng góp','Kiểm tra số lượng, kiểu tệp, dung lượng và quyền đọc tệp của người gửi hoặc quản trị; nhóm Proposals đạt.'),('KT07','Quyền sở hữu đóng góp','Không đọc chi tiết của tài khoản khác; lọc và sắp xếp không làm mất phạm vi người gửi; nhóm Proposals đạt.'),('KT08','Xét duyệt lặp hoặc phiên bản cũ','Không ghi đè quyết định mới từ biểu mẫu cũ; cần lý do khi từ chối; nhóm Proposals đạt.'),('KT09','Khóa tài khoản','Ngăn tự khóa, bảo vệ quản trị viên cuối cùng và vô hiệu hóa phiên cũ; nhóm Accounts đạt.'),('KT10','Nhập dữ liệu bản đồ','Chạy thử, kiểm tra toàn bộ lô, trùng nguồn và tránh sửa bản ghi đã điều chỉnh; ImportMapPlacesTest thuộc nhóm Admin.'),('KT11','Đã lưu','Lưu riêng, tránh trùng và chỉ hiện điểm công khai; được kiểm tra trong nhóm tài khoản/xác thực của dự án.')],[1.5,4.7,9.8],caption='Các tình huống kiểm thử chức năng và bảo vệ dữ liệu')
h2('5.4  Kiểm tra cơ sở dữ liệu MySQL')
paras('''Lệnh app:audit-database --require-mysql --check-files --json được chạy với chế độ chỉ đọc. Kết quả là 78 tiêu chí đạt, 0 tiêu chí lỗi và 0 tiêu chí bỏ qua. Phạm vi công cụ chủ yếu bao phủ năm bảng nghiệp vụ gốc gồm người dùng, loại tiện ích, địa điểm, ảnh và nhật ký duyệt; kiểm tra này không tự bao phủ mọi cột và bảng bổ sung về sau.

Các nhóm kiểm tra gồm cột cần thiết, khóa chính và khóa duy nhất, chỉ mục, khóa ngoại, bản ghi mồ côi, giá trị nghiệp vụ, engine, bộ ký tự và CHECK của MySQL. Với lựa chọn --check-files, công cụ còn đối chiếu tệp ảnh trong phạm vi hỗ trợ. Đây là kiểm tra tính nhất quán dữ liệu và cấu trúc, không phải kiểm tra xâm nhập hoặc đánh giá an toàn toàn diện.''')
table(['Nhóm kiểm tra','Kết quả ghi nhận','Cách hiểu'],[
('Cấu trúc và khóa','Đạt các tiêu chí thuộc công cụ','Những trường, chỉ mục và quan hệ được khai báo cần thiết đã được tìm thấy.'),('Toàn vẹn dữ liệu','Không ghi nhận vi phạm trong kiểm tra','Không có bản ghi mồ côi hoặc giá trị sai thuộc các điều kiện mà công cụ đang kiểm tra.'),('MySQL đặc thù','Đã kiểm tra và đạt','Engine InnoDB, utf8mb4 và các CHECK được công cụ đối chiếu.'),('Tệp ảnh','Không ghi nhận vi phạm','Các ảnh được công cụ biết tới khớp kiểm tra; chưa thay thế kiểm tra riêng mọi kho tệp.'),('Phạm vi ngoài công cụ','Cần kiểm tra bổ sung','Bảng đã lưu, ảnh đại diện, dữ liệu nguồn và bảng kỹ thuật mới cần tiếp tục mở rộng tiêu chí.')],[4,4.2,7.8],caption='Diễn giải kết quả kiểm tra cơ sở dữ liệu')
h2('5.5  Quan sát giao diện trên trình duyệt')
paras('''Các trang đăng nhập, đăng ký, quên mật khẩu, Khám phá, Đã lưu, Đóng góp, gửi địa điểm, tổng quan quản trị, quản lý địa điểm, danh mục, kiểm duyệt và Tài khoản được mở bằng Chrome để lấy ảnh báo cáo. Kịch bản chụp bổ sung thao tác chọn loại ATM và mở công cụ cắt ảnh đại diện; không lưu ảnh, gửi đề xuất hay chỉnh sửa địa điểm trong quá trình chụp.

Trong các lần chụp hoàn tất, không ghi nhận lỗi pageerror của JavaScript. Danh sách ATM hiển thị hai bản ghi cùng biểu tượng tương ứng; trang Đã lưu thể hiện trạng thái rỗng đúng với tài khoản; phần Đóng góp hiển thị danh sách và số đếm theo dữ liệu hiện có. Ảnh đại diện được mở ở chế độ xem trước và hủy, không làm thay đổi hồ sơ đang sử dụng.

Các quan sát này xác nhận trạng thái giao diện ở những trang và thao tác cụ thể. Chưa có ma trận tương thích đầy đủ cho nhiều hệ điều hành, trình duyệt và công nghệ hỗ trợ. Những phần cần bổ sung gồm bàn phím trên toàn bộ bản đồ, trạng thái mất mạng kéo dài, độ tương phản và các tình huống dữ liệu rất dài.''')
h2('5.6  Đánh giá mức độ hoàn thành')
table(['Hạng mục','Hiện trạng','Cần tiếp tục'],[
('Tra cứu và bản đồ','Đã triển khai với lọc, ghim biểu tượng, chi tiết, ranh giới và phân trang.','Đo hiệu năng, cải thiện dữ liệu và cách tải khi số điểm tăng.'),('Lưu địa điểm','Đã có luồng lưu/bỏ lưu và danh sách riêng.','Mở rộng kiểm thử giao diện theo nhiều trạng thái dữ liệu.'),('Đóng góp và xét duyệt','Đã có biểu mẫu, ảnh riêng, trạng thái và nhật ký.','Xem xét cho thành viên sửa và gửi lại nội dung bị từ chối.'),('Ảnh đại diện','Đã có công cụ kéo, phóng, xoay và lưu ảnh.','Đánh giá thêm định dạng/thiết bị và trải nghiệm thao tác cảm ứng.'),('Đăng ký và đăng nhập','Đã có xử lý xác thực và giới hạn tần suất.','Hoàn thiện vận hành thực tế và cân nhắc xác minh email.'),('Quên mật khẩu','Có token, biểu mẫu và xử lý đặt lại.','Cấu hình SMTP, kiểm tra gửi và nhận thư thật.'),('Đổi email/mật khẩu trong Tài khoản','Mới có giao diện, nút lưu đang vô hiệu hóa.','Bổ sung tuyến, xác minh mật khẩu hiện tại, kiểm thử và cập nhật phiên.'),('Quản trị','Có danh mục, địa điểm, duyệt, thùng rác và khóa tài khoản.','Cập nhật bài kiểm thử còn kỳ vọng văn bản cũ và chạy lại.'),('Dữ liệu và CSDL','Có bộ dữ liệu tham khảo, tên bảng mới, ràng buộc và kiểm tra.','Khảo sát thực địa, mở rộng kiểm tra cho bảng mới và đo truy vấn.'),('Triển khai Internet','Đang chạy cục bộ bằng Docker Compose.','Chuẩn bị hosting, HTTPS, thư, backup định kỳ và giám sát.')],[3.8,6.2,6],caption='Mức độ hoàn thành và phần còn lại của sản phẩm')
h2('5.7  Hạn chế của dữ liệu và cách trình bày kết quả')
paras('''Bộ dữ liệu hiện có số lượng nhỏ và phân bố chưa đều theo loại tiện ích hoặc địa bàn. Năm bản ghi thử nghiệm vẫn nằm trong danh sách công khai; chúng cần được ẩn hoặc tách khỏi dữ liệu phục vụ người dùng thật. Nguồn danh bạ có thể dùng địa chỉ trước sắp xếp hoặc chưa phản ánh thay đổi hoạt động. Một điểm gần nhau trên bản đồ cũng có thể thuộc hai tiện ích khác nhau trong cùng khuôn viên; thuật toán tránh trùng không thay thế kiểm tra nghiệp vụ từng trường hợp.

Ranh giới GeoJSON là dữ liệu tham khảo từ nguồn được lưu phiên bản. Ứng dụng dùng lớp này để hỗ trợ tra cứu trong phạm vi đồ án, không dùng để xác định pháp lý thửa đất hoặc quyền quản lý hành chính. Các thông tin diện tích có trong metadata không được suy diễn thành kết quả đo đạc của sinh viên.

Về kỹ thuật, các kiểm thử dùng SQLite giúp tách dữ liệu thử nghiệm nhưng không tái tạo hoàn toàn hành vi đồng thời và kiểm tra không gian của MySQL. Cần bổ sung kịch bản tích hợp MySQL trên môi trường riêng, kiểm tra SMTP thật và đánh giá an toàn trước khi đưa vào dùng rộng rãi.''')

h1('CHƯƠNG 6  KẾT LUẬN VÀ HƯỚNG PHÁT TRIỂN')
h2('6.1  Kết quả đạt được')
paras('''Đến ngày 16/11/2026, StartMap đã hình thành được chu trình quản lý và tra cứu tiện ích cộng đồng: dữ liệu được tạo hoặc nhập có nguồn, đề xuất của người dùng được lưu riêng để xét duyệt, các địa điểm đủ điều kiện được đưa lên bản đồ và có thể lưu lại theo tài khoản. Giao diện đã có nhận diện StartMap, điều hướng ba mục và các biểu tượng phân biệt loại tiện ích.

Về dữ liệu, đồ án đã giới hạn phạm vi theo bốn phường Trà Vinh, Hòa Thuận, Nguyệt Hóa và Long Đức thuộc tỉnh Vĩnh Long, tổ chức chín loại tiện ích với 28 điểm công khai, trong đó có 5 bản ghi thử nghiệm cần tách khi công bố. Cơ sở dữ liệu được đặt tên bảng tiếng Việt không dấu, có quan hệ, chỉ mục và ràng buộc phù hợp với các truy vấn đã triển khai. Công cụ kiểm tra MySQL hỗ trợ theo dõi tính nhất quán trong phạm vi được thiết kế.

Về chức năng tài khoản, các luồng đăng ký, đăng nhập, đăng xuất, đặt lại mật khẩu bằng token và thay ảnh đại diện đã có xử lý máy chủ. Trang Tài khoản có công cụ chỉnh ảnh với nút lưu; các thao tác mang tính cá nhân như danh sách lưu và đóng góp được giới hạn theo người dùng. Khu vực quản trị đã có công cụ danh mục, địa điểm, xét duyệt, thùng rác và trạng thái tài khoản.

Kết quả kiểm thử cho thấy phần lớn bài kiểm tra chức năng hiện có hoàn thành, đồng thời chỉ ra một bài còn lệch nội dung giao diện cần cập nhật. Qua thực hiện đề tài, em có điều kiện vận dụng thiết kế dữ liệu quan hệ, tổ chức mã nguồn Laravel, xử lý bản đồ và kiểm thử các luồng có phân quyền vào cùng một sản phẩm.''')
h2('6.2  Những nội dung chưa hoàn tất')
paras('''Hệ thống chưa được nghiệm thu như một dịch vụ vận hành công khai. Chức năng khôi phục mật khẩu chưa gửi thư thật vì môi trường còn dùng nhật ký; đổi email và mật khẩu trong trang Tài khoản chưa có xử lý lưu. Dữ liệu địa điểm chưa được xác minh thực địa toàn bộ và chưa bảo đảm bao phủ mọi cơ sở trong phạm vi nghiên cứu.

Các đánh giá hiệu năng tải lớn, tương thích nhiều trình duyệt, an toàn độc lập và phục hồi từ bản sao lưu trên một môi trường tách biệt chưa có kết quả đủ để kết luận. Việc ghi rõ các nội dung này giúp phân biệt phần đã triển khai với phần dự kiến, đồng thời xác định công việc cần làm trước buổi trình diễn và giai đoạn hoàn thiện tiếp theo.''')
h2('6.3  Kế hoạch hoàn thiện theo thứ tự ưu tiên')
table(['Ưu tiên','Công việc','Tiêu chí hoàn thành đề xuất'],[
('1','Cập nhật kiểm thử giao diện quản trị và chạy lại các nhóm liên quan.','Không còn bài thất bại do thay đổi nhãn giao diện; kiểm tra đúng quyền thao tác.'),('2','Cấu hình gửi thư và kiểm thử quên mật khẩu bằng hộp thư thử nghiệm.','Nhận được liên kết, đổi mật khẩu thành công; liên kết hết hạn hoặc dùng lại bị chặn.'),('3','Hoàn thiện đổi email và đổi mật khẩu trong Tài khoản.','Xác nhận danh tính, kiểm tra email trùng, lưu thành công và thu hồi phiên khi cần.'),('4','Rà soát nguồn của 28 điểm công khai và ẩn 5 điểm thử nghiệm.','Kiểm tra tên, địa chỉ, tọa độ và tình trạng; có ghi nhận ngày xác minh, không tạo dữ liệu giả.'),('5','Mở rộng kiểm tra CSDL và kiểm thử tích hợp MySQL.','Bao phủ thêm bảng đã lưu, ảnh đại diện, nguồn nhập và các tình huống đồng thời.'),('6','Chuẩn bị môi trường triển khai và sao lưu.','Có HTTPS, cấu hình bí mật phù hợp, gửi thư, sao lưu và thử khôi phục ở môi trường riêng.')],[2,7,7],caption='Thứ tự ưu tiên cho giai đoạn hoàn thiện')
h2('6.4  Hướng phát triển mở rộng')
paras('''Sau khi ổn định chức năng cốt lõi, hệ thống có thể bổ sung luồng sửa và gửi lại đóng góp, ghi nhận ngày khảo sát, báo cáo thông tin sai và bảng thống kê chất lượng dữ liệu. Những tính năng này cần giữ nguyên tắc không tự động công khai nội dung chưa được kiểm tra.

Khi dữ liệu tăng, có thể đánh giá tải theo vùng nhìn, gom cụm ghim, bộ nhớ đệm và chỉ mục không gian. Việc mở rộng phạm vi ra địa bàn khác cần cập nhật lớp ranh giới, danh mục nguồn và tiêu chí kiểm tra. Nếu cần cung cấp ứng dụng di động hoặc phục vụ nhiều hệ thống, có thể nghiên cứu tách API và lớp nghiệp vụ thành thành phần triển khai độc lập, dựa trên nhu cầu thực tế thay vì chỉ thay đổi cách đặt tên kiến trúc.''')

h1('TÀI LIỆU THAM KHẢO')
paras('''Các tài liệu trực tuyến dưới đây được đối chiếu ngày 16/11/2026. Những mô tả về hiện trạng chức năng, số liệu và kết quả chạy thử trong báo cáo dựa vào mã nguồn cùng cơ sở dữ liệu của đồ án. Các nguồn bản đồ và danh bạ là tài liệu tham khảo cho dữ liệu, không được xem là xác nhận hoạt động theo thời gian thực.''')
def hyperlink(pp,label,url):
    from docx.opc.constants import RELATIONSHIP_TYPE
    rid=pp.part.relate_to(url,RELATIONSHIP_TYPE.HYPERLINK,is_external=True)
    h=OxmlElement('w:hyperlink');h.set(qn('r:id'),rid)
    r=OxmlElement('w:r');pr=OxmlElement('w:rPr');color=OxmlElement('w:color');color.set(qn('w:val'),'000000');pr.append(color);u=OxmlElement('w:u');u.set(qn('w:val'),'single');pr.append(u);r.append(pr);tt=OxmlElement('w:t');tt.text=label;r.append(tt);h.append(r);pp._p.append(h)
refs=[
('Ủy ban Thường vụ Quốc hội','Nghị quyết 1687/NQ-UBTVQH15 về sắp xếp đơn vị hành chính cấp xã của tỉnh Vĩnh Long năm 2025','https://xaydungchinhsach.chinhphu.vn/toan-van-nghi-quyet-so-1687-nq-ubtvqh15-sap-xep-cac-dvhc-cap-xa-cua-tinh-vinh-long-nam-2025-11925061621323394.htm'),
('Laravel','Tài liệu Laravel phiên bản 13','https://laravel.com/framework/docs/13.x'),
('Oracle MySQL','MySQL 8.4 Reference Manual về ràng buộc khóa ngoại','https://dev.mysql.com/doc/refman/8.4/en/create-table-foreign-keys.html'),
('Leaflet','Tài liệu API Leaflet phiên bản 1.9.4','https://leafletjs.com/reference-1.9.4.html'),
('OpenStreetMap Foundation','Copyright and License','https://www.openstreetmap.org/copyright'),
('Docker','Tài liệu Docker Compose','https://docs.docker.com/compose/'),
('Thang Le Quoc và cộng đồng','Vietnamese Provinces Database','https://github.com/thanglequoc/vietnamese-provinces-database'),
('Laravel','Tài liệu đặt lại mật khẩu Laravel 13','https://laravel.com/framework/docs/13.x/passwords'),
('Đồ án StartMap','Mã nguồn, migration, tuyến, kiểm thử và bộ dữ liệu tra-vinh-places-20261116.json tại ngày lập báo cáo',None)]
for i,(author,title,url) in enumerate(refs,1):
    z=p(style_name='Book Body');z.paragraph_format.first_line_indent=Cm(0);z.paragraph_format.space_after=Pt(10);z.add_run(f'[{i}] {author}. ')
    if url:hyperlink(z,title,url);z.add_run('. Truy cập ngày 16/11/2026.')
    else:z.add_run(title+'. Tài liệu nội bộ của đề tài.')

h1('PHỤ LỤC A  DỮ LIỆU VÀ CÁCH TRUY VẾT')
h2('A.1  Danh sách địa điểm công khai tại mốc báo cáo')
paras('''Bảng sau lấy từ API công khai của ứng dụng ngày lập báo cáo, gồm 22 bản ghi nhập từ nguồn tham khảo, 1 điểm ATM nhập tay và 5 bản ghi thử nghiệm. Dòng mang tên thử nghiệm hoặc minh họa không phải bằng chứng cơ sở thực tế. Tên được giữ như dữ liệu hiện có; một số tên cơ sở vẫn chứa cách gọi Trà Vinh theo thương hiệu hoặc nguồn lịch sử. Danh sách phục vụ đối chiếu sản phẩm và không khẳng định các cơ sở đều đang hoạt động. Địa chỉ và tọa độ chi tiết được tra cứu trong ứng dụng và nguồn kèm theo từng bản ghi.''')
public=json.loads((W/'public-places.json').read_text(encoding='utf-8'))
items=public['data']
assert len(items)==28
table(['STT','Tên địa điểm','Loại tiện ích'],[(str(i+1),v['name'],v['category']['name']) for i,v in enumerate(items)],[1.3,10.9,3.8],caption='Danh mục 28 địa điểm đang công khai')
h2('A.2  Dấu vết nguồn và giới hạn')
paras('''Các bản ghi nhập có source_provider, source_id, source_url và source_imported_at. Khi rà soát một địa điểm, cần mở URL nguồn, kiểm tra tên và tọa độ, đối chiếu khu vực và bổ sung kết quả khảo sát nếu có. Các địa điểm từ bộ dữ liệu trước có thể chưa mang đủ thông tin nguồn theo cấu trúc mới; không xem trường nguồn trống là đã được xác minh.

Bộ nhập có dữ liệu OpenStreetMap và các tham chiếu từ EVCS, TaniTour, Sổ Tay Vàng và WorldPlaces. Chúng là nguồn tổng hợp với mức tin cậy khác nhau. Các nguồn phụ được lưu để người quản lý truy vết, không thay cho thông tin do chính cơ sở xác nhận. Đường dẫn dưới đây là ví dụ từ bộ dữ liệu của đồ án, không phải kết quả xác minh mới trong quá trình viết báo cáo.''')
examples=[
('Bệnh viện Đa khoa TP Trà Vinh trên OpenStreetMap','https://www.openstreetmap.org/way/288574311'),
('Điểm trạm sạc tại Vincom Plaza Trà Vinh','https://evcs.vn/tram-sac-vinfast-vincom-plaza-tra-vinh-c.tvi0014.html'),
('Danh bạ hiệu thuốc FPT Long Châu','https://sotayvang.com/nha-thuoc-fpt-long-chau-phuong-3/'),
('Danh bạ dịch vụ thuê ô tô','https://tanitour.vn/thue-xe-du-lich-o-to-tu-lai-tra-vinh-phuong-2/'),
('Tham chiếu danh bạ Ngọc Anh','https://vietnam.worldplaces.me/vi/review/113933313-cho-thue-xe-du-lich-ngoc-anh.html')]
for label,url in examples:
    z=p(style_name='Book Small');hyperlink(z,label,url)

h1('PHỤ LỤC B  HƯỚNG DẪN CHẠY VÀ TRÌNH DIỄN')
h2('B.1  Khởi động và kiểm tra môi trường')
paras('''Hướng dẫn này áp dụng cho bản mã nguồn đã có phụ thuộc và tệp cấu hình môi trường phù hợp. Trước khi chuyển sang máy khác, cần kiểm tra phiên bản Docker, PHP và các gói trong tệp khóa của dự án. Không chia sẻ tệp .env, thông tin kết nối riêng hoặc mật khẩu đăng nhập trong báo cáo.''')
for line in ['docker compose up -d','docker compose --profile tools up -d phpmyadmin','docker compose exec -T web php artisan migrate:status','docker compose exec -T web php artisan app:check-public-places --json']:
    p(line,'Book Code')
paras('''Sau khi các dịch vụ sẵn sàng, mở ứng dụng tại http://127.0.0.1:8080. Tài khoản quản trị cần được tạo và bàn giao theo kênh riêng. phpMyAdmin là công cụ kiểm tra dữ liệu tại cổng 8081; quyền MySQL và quyền admin của ứng dụng là hai cơ chế riêng, dù có thể được người triển khai cấu hình tên đăng nhập theo nhu cầu cá nhân.''')
h2('B.2  Kịch bản trình diễn đề xuất')
table(['Bước','Thao tác','Điểm cần trình bày'],[
('1','Mở Khám phá khi chưa đăng nhập.','Bốn phường và ranh giới màu; Trống chưa hiển thị tiện ích.'),('2','Chọn ATM và tìm trong tất cả bốn phường.','Hai điểm theo dữ liệu hiện tại; biểu tượng ATM; danh sách đồng bộ với ghim.'),('3','Chọn một địa điểm và mở chi tiết.','Tên, địa chỉ, mô tả và nguồn nếu có; phân biệt dữ liệu tham khảo với thông tin đã xác minh.'),('4','Đăng nhập tài khoản thành viên và lưu một điểm dùng để demo.','Danh sách riêng; bỏ lưu để trả lại trạng thái nếu cần.'),('5','Mở Đóng góp, gửi một điểm thử hợp lệ trên môi trường demo riêng.','Tọa độ, ảnh và trạng thái chờ; chưa xuất hiện ở API công khai.'),('6','Dùng quản trị viên duyệt hoặc từ chối điểm thử.','Quyền admin, lý do từ chối và nhật ký; thay đổi công khai có điều kiện.'),('7','Mở Tài khoản và chọn một ảnh thử.','Kéo, phóng, xoay, hủy hoặc lưu; nêu rõ hai vùng đổi email/mật khẩu còn đang hoàn thiện.'),('8','Mở Quên mật khẩu và trình bày luồng token.','Môi trường hiện ghi thư vào nhật ký; không tuyên bố đã gửi email thật.'),('9','Mở kết quả kiểm tra và số liệu dữ liệu.','202 bài đã chạy, 1 bài giao diện cần cập nhật; 78 tiêu chí CSDL đạt trong phạm vi công cụ.')],[1.3,6.8,7.9],caption='Kịch bản trình diễn sản phẩm với giáo viên')
paras('''Các bước tạo điểm, lưu điểm hoặc thay ảnh là thao tác thay đổi dữ liệu khi người trình diễn thực hiện. Nên dùng tài khoản và dữ liệu thử riêng, có sao lưu trước khi trình bày. Quá trình lấy ảnh cho cuốn báo cáo này chỉ xem trang và mở bản xem trước ảnh, không thực hiện những thay đổi dữ liệu trong kịch bản đề xuất.''')
h2('B.3  Lệnh kiểm tra kết quả')
for line in ['docker compose exec -T web vendor/bin/phpunit -c phpunit.auth.xml','docker compose exec -T web vendor/bin/phpunit -c phpunit.admin.xml','docker compose exec -T web vendor/bin/phpunit -c phpunit.accounts.xml','docker compose exec -T web vendor/bin/phpunit -c phpunit.places.xml','docker compose exec -T web vendor/bin/phpunit -c phpunit.proposals.xml','docker compose exec -T web php artisan app:audit-database','  --require-mysql --check-files --json']:
    p(line,'Book Code')
paras('''Dòng --require-mysql --check-files --json là phần tiếp theo của lệnh kiểm tra cơ sở dữ liệu ở dòng phía trên, được tách để dễ đọc khi in. Các bộ kiểm thử phải dùng đúng cấu hình SQLite tạm của dự án; không thay bằng thao tác migrate:fresh trên cơ sở dữ liệu trình diễn. Kết quả kiểm thử có thể thay đổi khi sửa mã nguồn, nên cần chạy lại trước buổi bảo vệ.''')

# Final document metadata and field-refresh instruction.
d.core_properties.title='Báo cáo đồ án StartMap tại khu vực Trà Vinh'
d.core_properties.subject='Website tra cứu và đóng góp tiện ích cộng đồng'
d.core_properties.author='Trần Quốc Khánh'
d.core_properties.keywords='StartMap, Laravel, bản đồ, tiện ích cộng đồng, Trà Vinh'
uf=d.settings.element.find(qn('w:updateFields'))
if uf is None:uf=OxmlElement('w:updateFields');d.settings.element.append(uf)
uf.set(qn('w:val'),'true')
d.save(OUT)
assert hashlib.sha256(REF.read_bytes()).hexdigest()==baseline['sha256']
print(json.dumps({'output':str(OUT),'figures':FCOUNT,'tables':TCOUNT,'paragraphs':len(d.paragraphs),'sections':len(d.sections)},ensure_ascii=False))
