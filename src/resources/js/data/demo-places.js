// BẢN GIAO DIỆN MINH HỌA: các điểm dưới đây không đọc hoặc ghi bảng places.
// Tên, địa chỉ, tọa độ đều là dữ liệu mô phỏng để thử bố cục và tương tác.
export const sampleCategories = [
    ['tram-xang', 'Trạm xăng'], ['khach-san', 'Khách sạn'], ['atm', 'ATM'],
    ['benh-vien', 'Bệnh viện'], ['rua-xe-o-to', 'Rửa xe ô tô'],
    ['dich-vu-cong-cong', 'Dịch vụ công cộng'], ['diem-sua-xe', 'Điểm sửa xe'],
    ['tram-sac', 'Trạm sạc'], ['nha-thuoc', 'Nhà thuốc'], ['diem-uong-nuoc', 'Điểm uống nước'],
].map(([slug, name]) => ({ slug, name }));

export const samplePlaces = [
    { id: 1, name: 'Trạm xăng minh họa 01', category: 'tram-xang', address: 'Điểm mô phỏng A · Không phải địa chỉ thực tế', lat: 9.938, lng: 106.338 },
    { id: 2, name: 'ATM minh họa 01', category: 'atm', address: 'Điểm mô phỏng B · Không phải địa chỉ thực tế', lat: 9.932, lng: 106.345 },
    { id: 3, name: 'Bệnh viện minh họa 01', category: 'benh-vien', address: 'Điểm mô phỏng C · Không phải địa chỉ thực tế', lat: 9.943, lng: 106.352 },
    { id: 4, name: 'Nhà thuốc minh họa 01', category: 'nha-thuoc', address: 'Điểm mô phỏng D · Không phải địa chỉ thực tế', lat: 9.925, lng: 106.341 },
    { id: 5, name: 'Trạm sạc minh họa 01', category: 'tram-sac', address: 'Điểm mô phỏng E · Không phải địa chỉ thực tế', lat: 9.937, lng: 106.361 },
    { id: 6, name: 'Điểm uống nước minh họa 01', category: 'diem-uong-nuoc', address: 'Điểm mô phỏng F · Không phải địa chỉ thực tế', lat: 9.928, lng: 106.356 },
];
