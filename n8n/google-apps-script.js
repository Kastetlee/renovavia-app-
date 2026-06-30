// RenovaVia — Google Apps Script: приём предзаписей из n8n
// Разместить: Google Sheets → Расширения → Apps Script

// ID таблицы — подставить свой
const SPREADSHEET_ID = '';

function doPost(e) {
  try {
    var data = JSON.parse(e.postData.contents);
    var ss = SpreadsheetApp.openById(SPREADSHEET_ID);
    var role = data.role || 'unknown';

    // Заголовки колонок
    var headers = ['Name', 'Email', 'Phone', 'Role', 'Date', 'RefCode', 'Ref', 'IP'];

    // Запись в общий лист «Все предзаписи»
    var sheetAll = ss.getSheetByName('Все предзаписи');
    if (!sheetAll) {
      sheetAll = ss.insertSheet('Все предзаписи');
      sheetAll.appendRow(headers);
      sheetAll.getRange(1, 1, 1, headers.length).setFontWeight('bold');
    }
    sheetAll.appendRow([
      data.name || '',
      data.email || '',
      data.phone || '',
      data.role || '',
      data.date || new Date().toISOString(),
      data.refCode || '',
      data.ref || '',
      data.ip || ''
    ]);

    // Запись в лист по роли
    var roleNames = {
      'patient': 'Пациенты',
      'relative': 'Родственники',
      'doctor': 'Врачи',
      'clinic': 'Клиники',
      'healthy': 'Здоровые'
    };
    var sheetName = roleNames[role] || 'Другие';
    var sheetRole = ss.getSheetByName(sheetName);
    if (!sheetRole) {
      sheetRole = ss.insertSheet(sheetName);
      sheetRole.appendRow(headers);
      sheetRole.getRange(1, 1, 1, headers.length).setFontWeight('bold');
    }
    sheetRole.appendRow([
      data.name || '',
      data.email || '',
      data.phone || '',
      data.role || '',
      data.date || new Date().toISOString(),
      data.refCode || '',
      data.ref || '',
      data.ip || ''
    ]);

    return ContentService
      .createTextOutput(JSON.stringify({ok: true}))
      .setMimeType(ContentService.MimeType.JSON);

  } catch(err) {
    return ContentService
      .createTextOutput(JSON.stringify({ok: false, error: err.message}))
      .setMimeType(ContentService.MimeType.JSON);
  }
}

// Тестовая функция — запустить вручную для проверки
function testPost() {
  var e = {
    postData: {
      contents: JSON.stringify({
        name: 'Тест Иванов',
        email: 'test@mail.ru',
        phone: '+79001234567',
        role: 'patient',
        date: '2026-05-23T18:00:00+03:00',
        refCode: 'TEST1234',
        ref: 'yandex',
        ip: 'abc123'
      })
    }
  };
  var result = doPost(e);
  Logger.log(result.getContent());
}
