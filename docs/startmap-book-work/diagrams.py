from PIL import Image, ImageDraw, ImageFont
from pathlib import Path
import textwrap, math
OUT=Path(__file__).parent
F='C:/Windows/Fonts/arial.ttf'; FB='C:/Windows/Fonts/arialbd.ttf'
def font(n=26,b=False): return ImageFont.truetype(FB if b else F,n)
def canvas(w,h):
 im=Image.new('RGB',(w,h),'white');return im,ImageDraw.Draw(im)
def center(d,xy,t,n=26,b=False,fill='#172D2B'):
 d.multiline_text(xy,t,font=font(n,b),fill=fill,anchor='mm',align='center',spacing=10)
def box(d,rect,title,body='',fill='#F2F7F5',n=26):
 d.rounded_rectangle(rect,12,fill=fill,outline='#526963',width=2)
 x1,y1,x2,y2=rect
 center(d,((x1+x2)/2,y1+35),title,n,True)
 if body:center(d,((x1+x2)/2,(y1+y2)/2+28),body,n-1)
def arrow(d,pts,label=None,at=None):
 d.line(pts,fill='#425B54',width=3)
 a,b=pts[-2],pts[-1]; theta=math.atan2(b[1]-a[1],b[0]-a[0]);s=13
 d.polygon([b,(b[0]-s*math.cos(theta-.45),b[1]-s*math.sin(theta-.45)),(b[0]-s*math.cos(theta+.45),b[1]-s*math.sin(theta+.45))],fill='#425B54')
 if label:
  x,y=at if at else ((a[0]+b[0])/2,(a[1]+b[1])/2-20)
  bbox=d.textbbox((x,y),label,font=font(22),anchor='mm');d.rectangle((bbox[0]-5,bbox[1]-3,bbox[2]+5,bbox[3]+3),fill='white');center(d,(x,y),label,22)
def save(im,name):im.save(OUT/name)

im,d=canvas(1400,960)
center(d,(700,35),'KIẾN TRÚC LOGIC VÀ TRIỂN KHAI STARTMAP',30,True)
box(d,(40,85,1360,245),'Tầng trình bày','Trình duyệt  ·  Blade và Bootstrap  ·  JavaScript mô-đun\nLeaflet và lớp ranh giới GeoJSON',n=29)
arrow(d,[(700,245),(700,305)],'HTTP và JSON',at=(890,274))
d.rounded_rectangle((40,305,1360,710),12,outline='#15785F',width=3)
center(d,(700,345),'Container web  ·  Apache và PHP 8.4  ·  Laravel 13',28,True)
box(d,(80,390,475,555),'Tiếp nhận yêu cầu','Route · Middleware\nFormRequest · Controller')
box(d,(515,390,910,555),'Xử lý nghiệp vụ','Services · Transaction\nPhân quyền · Kiểm duyệt')
box(d,(950,390,1320,555),'Truy cập dữ liệu','Eloquent Model\nQuery Builder · Resource')
arrow(d,[(475,475),(515,475)]);arrow(d,[(910,475),(950,475)])
center(d,(700,640),'Các lớp chạy trong cùng ứng dụng Laravel\nChưa tách tầng nghiệp vụ thành dịch vụ triển khai độc lập',26)
arrow(d,[(370,710),(370,775)],'SQL',at=(440,745))
arrow(d,[(1040,710),(1040,775)],'Đọc và ghi tệp',at=(1165,745))
box(d,(55,775,680,925),'Container db  ·  MySQL 8.4','ban_do_tien_ich  ·  InnoDB  ·  utf8mb4',n=27)
box(d,(735,775,1350,925),'Kho tệp riêng của ứng dụng','Ảnh đóng góp  ·  Ảnh đại diện  ·  Bản sao lưu',n=27)
save(im,'architecture.png')

im,d=canvas(1400,1080)
center(d,(700,35),'NHÓM CHỨC NĂNG THEO TÁC NHÂN',30,True)
d.rounded_rectangle((355,80,1380,1070),10,outline='#526963',width=2)
center(d,(865,115),'Hệ thống StartMap',28,True)
def actor(x,y,label):
 d.ellipse((x-21,y-62,x+21,y-20),outline='#263D37',width=3);d.line([(x,y-20),(x,y+45)],fill='#263D37',width=3);d.line([(x-40,y+5),(x+40,y+5)],fill='#263D37',width=3);d.line([(x,y+45),(x-35,y+100)],fill='#263D37',width=3);d.line([(x,y+45),(x+35,y+100)],fill='#263D37',width=3);center(d,(x,y+133),label,26,True)
def oval(x,y,txt):
 d.ellipse((x,y,x+400,y+100),fill='#F3F7F5',outline='#526963',width=2);center(d,(x+200,y+50),txt,25);return(x,y+50)
actor(125,230,'Khách');actor(125,555,'Thành viên');actor(125,895,'Quản trị viên')
cases=[(420,170,'Tra cứu và xem bản đồ'),(910,170,'Xem chi tiết địa điểm'),(420,320,'Đăng ký và đăng nhập'),(910,320,'Yêu cầu đặt lại mật khẩu'),(420,490,'Lưu và bỏ lưu địa điểm'),(910,490,'Gửi và theo dõi đóng góp'),(420,640,'Cắt và lưu ảnh đại diện'),(910,640,'Xem thông tin tài khoản'),(420,820,'Quản lý địa điểm và loại'),(910,820,'Duyệt hoặc từ chối đề xuất'),(420,955,'Khóa và mở khóa tài khoản')]
for x,y,t in cases:oval(x,y,t)
for a,targets in [((170,250),[(420,220),(420,370)]),((170,575),[(420,540),(420,690)]),((170,915),[(420,870),(420,1005)])]:
 for target in targets:d.line([a,target],fill='#71857F',width=2)
save(im,'usecases.png')

im,d=canvas(1400,1120)
center(d,(700,35),'LƯỢC ĐỒ QUAN HỆ CÁC BẢNG NGHIỆP VỤ',30,True)
def entity(rect,title,lines):
 x,y,x2,y2=rect;d.rectangle(rect,fill='#FFFFFF',outline='#365A4D',width=2);d.rectangle((x,y,x2,y+52),fill='#E9F1ED');center(d,((x+x2)/2,y+27),title,25,True)
 for i,t in enumerate(lines):d.text((x+14,y+66+i*32),t,font=font(23),fill='#142D25')
entity((30,90,420,335),'nguoi_dung',['PK id','name, email UNIQUE','password, role, is_active','auth_version, avatar_path'])
entity((980,90,1370,305),'loai_tien_ich',['PK id','name, slug UNIQUE','description, is_active'])
entity((500,380,930,705),'dia_diem',['PK id','FK category_id','FK submitted_by, reviewed_by','name, address','latitude, longitude','status, is_public, deleted_at','source_provider, source_id'])
entity((30,790,420,1040),'nhat_ky_duyet',['PK id','FK place_id, reviewed_by','decision, reason','created_at'])
entity((980,790,1370,1040),'anh_dia_diem',['PK id','FK place_id','path UNIQUE, mime_type','size, sort_order'])
entity((500,840,930,1085),'dia_diem_da_luu',['PK FK user_id','PK FK place_id','created_at','UNIQUE (user_id, place_id)'])
arrow(d,[(420,180),(460,180),(460,440),(500,440)],'1 : N người gửi',at=(580,330))
arrow(d,[(980,190),(960,190),(960,435),(930,435)],'1 : N',at=(1040,345))
arrow(d,[(500,620),(450,620),(450,850),(420,850)],'1 : N',at=(345,710))
arrow(d,[(930,620),(960,620),(960,850),(980,850)],'1 : N',at=(1070,710))
arrow(d,[(715,705),(715,840)],'1 : N',at=(790,770))
arrow(d,[(220,335),(220,530),(15,530),(15,1095),(485,1095),(485,930),(500,930)])
center(d,(225,1070),'Người dùng 1 : N bản ghi đã lưu',21)
center(d,(700,95),'PK khóa chính\nFK khóa ngoại',23)
center(d,(700,220),'Người duyệt của dia_diem và nhat_ky_duyet\ntham chiếu nguoi_dung\nCác quan hệ phụ không vẽ để tránh giao cắt',21)
save(im,'erd.png')

im,d=canvas(1400,880)
center(d,(700,40),'LUỒNG KIỂM DUYỆT VÀ ĐIỀU KIỆN CÔNG KHAI',30,True)
box(d,(410,90,990,205),'Thành viên gửi đề xuất','Kiểm tra dữ liệu và lưu ảnh riêng')
arrow(d,[(700,205),(700,255)])
box(d,(410,255,990,370),'pending','is_public = false')
arrow(d,[(700,370),(700,420)])
box(d,(410,420,990,520),'Quản trị viên kiểm tra','Khóa bản ghi và đối chiếu revision')
arrow(d,[(410,470),(285,470),(285,590)],'Từ chối',at=(280,440))
arrow(d,[(990,470),(1115,470),(1115,590)],'Duyệt',at=(1120,440))
box(d,(40,590,540,725),'rejected','Ẩn · Có lý do và nhật ký')
box(d,(860,590,1360,725),'approved','Có thể bật hoặc giữ ẩn')
arrow(d,[(1110,725),(1110,785),(700,785)])
center(d,(700,820),'Công khai khi đã duyệt, bật hiển thị, chưa xóa,\nloại tiện ích hoạt động và tọa độ thuộc phạm vi bốn phường',26,True)
save(im,'review-flow.png')

im,d=canvas(1400,980)
center(d,(700,35),'TRÌNH TỰ TRA CỨU ĐỊA ĐIỂM',30,True)
xs=[135,500,865,1230];names=['Người dùng','JavaScript','Laravel','MySQL']
for x,t in zip(xs,names):
 box(d,(x-120,90,x+120,175),t,n=27);d.line([(x,180),(x,925)],fill='#BECAC5',width=2)
events=[(0,1,235,'Chọn loại, phường và từ khóa'),(1,2,330,'GET /api/places và bộ lọc'),(2,3,430,'Truy vấn công khai và kiểm tra đa giác'),(3,2,530,'Các bản ghi phù hợp và tổng số'),(2,1,630,'JSON data, links và meta'),(1,0,735,'Vẽ ghim và danh sách cùng trang'),(0,1,825,'Mở chi tiết và đồng bộ ghim')]
for a,b,y,t in events:arrow(d,[(xs[a],y),(xs[b],y)],t,at=((xs[a]+xs[b])/2,y-25))
save(im,'search-sequence.png')

im,d=canvas(1400,850)
center(d,(700,40),'QUY TRÌNH THU THẬP VÀ NHẬP ĐỊA ĐIỂM',30,True)
stages=[('Nguồn bản đồ và danh bạ','Lưu URL, định danh và ngày lấy'),('Chuẩn hóa JSON','Tên có dấu · Loại tiện ích · Kinh vĩ độ'),('Kiểm tra trước khi nhập','Đa giác bốn phường · Danh mục · Trùng nguồn'),('Chạy thử để rà soát','23 ứng viên · 1 trùng · 22 bản ghi bổ sung'),('Nhập có kiểm soát','Transaction · Người nhập · Nhật ký duyệt')]
for i,(t,b) in enumerate(stages):
 y=100+i*140;box(d,(275,y,1125,y+105),t,b,n=27)
 if i<4:arrow(d,[(700,y+105),(700,y+140)])
center(d,(700,820),'Bộ dữ liệu hỗ trợ trình diễn; chưa xác minh toàn bộ bằng khảo sát thực địa',25)
save(im,'import-flow.png')
print('6 diagrams created')
