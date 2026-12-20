import type { Story } from './library'

// Root IDs verified against the Vietnamese Wikisource novel catalogue.
// Chapter lists are resolved from each work's own table of contents when opened.
const novels:[number,string][] = [
  [3513,'Ai làm được'],[5450,'Cay đắng mùi đời'],[4844,'Cha con nghĩa nặng'],
  [5868,'Chúa tàu Kim Quy'],[5850,'Chút phận linh đinh'],[5896,'Con nhà giàu'],
  [5462,'Con nhà nghèo'],[5933,'Cười gượng'],[5945,'Dây oan'],[5955,'Đóa hoa tàn'],
  [5968,'Đoạn tình'],[5984,'Hai khối tình'],[6052,'Kẻ làm người chịu'],[6118,'Khóc thầm'],
  [6133,'Lạc đường'],[6252,'Một đời tài sắc'],[6269,'Nặng gánh cang thường'],
  [4616,'Ngọn cỏ gió đùa'],[6302,'Nhơn tình ấm lạnh'],[5521,'Tỉnh mộng'],
]
export const indexedBooks:Story[] = [
  {title:'Đông Chu liệt quốc',author:'Phùng Mộng Long',genre:'Lịch sử',foreign:true,indexPage:15304,pages:[15304]},
  {title:'Ngọc lê hồn',author:'Từ Chẩm Á',genre:'Tình cảm',foreign:true,edition:'Ngô Văn Triện dịch',indexPage:55592,pages:[55592]},
  {title:'Tuyết hồng lệ sử',author:'Từ Chẩm Á',genre:'Tình cảm',foreign:true,edition:'Đoàn Tư Thuật dịch',indexPage:56774,pages:[56774]},
  ...novels.map(([id,title])=>({title,author:'Hồ Biểu Chánh',genre:id===5868?'Phiêu lưu':'Tiểu thuyết',indexPage:id,pages:[id]})),
]
