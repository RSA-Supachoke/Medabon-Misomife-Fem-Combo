<?php defined('PRIVATE_DIR') || exit; // the A4 sheet: shown only through sheet.php and edit.php, after login ?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>คำแนะนำการใช้ยา Medabon (A4 หน้าเดียวสำหรับคนไข้)</title>
  <meta name="description" content="เอกสารคำแนะนำการใช้ยา Medabon (Mifepristone และ Misoprostol) แบบ A4 หน้าเดียว สำหรับส่งให้ผู้รับบริการหรือพิมพ์แจก" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="styles.css?v=4" />
</head>
<body>
  <!-- Floating Action Toolbar (Hidden when printing/saving PDF) -->
  <div class="action-bar no-print" role="toolbar" aria-label="เครื่องมือพิมพ์และบันทึกเอกสาร">
    <div class="action-bar-inner">
      <div class="action-bar-title">
        <span class="dot-live" aria-hidden="true"></span>
        <span><strong>เอกสารคำแนะนำการใช้ยา Medabon</strong> · รูปแบบ A4 หน้าเดียว (กรอกวันเวลาให้คนไข้ก่อนบันทึก PDF ได้)</span>
      </div>
      <div class="action-bar-buttons">
        <div class="pack-switcher" role="group" aria-label="เลือกยี่ห้อยา">
          <button type="button" class="pack-switch-btn active" data-pack-mode="medabon">Medabon</button>
          <button type="button" class="pack-switch-btn" data-pack-mode="misomife">Misomife-Fem</button>
        </div>
        <label class="tool-btn tool-btn-ghost" for="custom-photo-input" title="เลือกรูปยาจากเครื่องของคุณ">
          เปลี่ยนรูปยา
        </label>
        <input type="file" id="custom-photo-input" accept="image/*" hidden />
        <button type="button" id="reset-fields-btn" class="tool-btn tool-btn-ghost">ล้างช่อง</button>
        <button type="button" id="open-link-modal-btn" class="tool-btn tool-btn-lock" title="สร้างลิงก์ส่วนตัวให้คนไข้เปิดดูด้วยเลขบัตรประชาชนและเบอร์โทร">
          <svg viewBox="0 0 20 20" width="15" height="15" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/>
          </svg>
          สร้างลิงก์เฉพาะคนไข้
        </button>
        <button type="button" id="save-image-btn" class="tool-btn tool-btn-accent">
          <svg viewBox="0 0 20 20" width="16" height="16" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M4 3a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V5a2 2 0 00-2-2H4zm12 12H4l4-8 3 6 2-4 3 6z" clip-rule="evenodd"/>
          </svg>
          บันทึกเป็นรูปภาพ (PNG)
        </button>
        <button type="button" id="print-pdf-btn" class="tool-btn tool-btn-primary">
          <svg viewBox="0 0 20 20" width="16" height="16" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M5 4v3H4a2 2 0 00-2 2v3a2 2 0 002 2h1v2a2 2 0 002 2h6a2 2 0 002-2v-2h1a2 2 0 002-2V9a2 2 0 00-2-2h-1V4a2 2 0 00-2-2H7a2 2 0 00-2 2zm8 0H7v3h6V4zm0 8H7v4h6v-4z" clip-rule="evenodd"/>
          </svg>
          พิมพ์ / PDF (A4)
        </button>
        <!-- staff/edit.php reuses this page and replaces the marked slots -->
        <!-- staff-slot:button -->
        <!-- Full address: the staff system needs PHP, so it runs only on this host, not on GitHub Pages -->
        <a href="https://medabon-misomife-fem-combo.webappthink.com/staff/" target="_blank" rel="noopener" class="tool-btn tool-btn-ghost" style="text-decoration: none">
          <svg viewBox="0 0 20 20" width="15" height="15" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"/>
          </svg>
          สำหรับเจ้าหน้าที่
        </a>
        <!-- /staff-slot:button -->
      </div>
    </div>
  </div>

  <!-- staff-slot:panel -->
  <!-- Single A4 Sheet -->
  <main class="sheet-stage">
    <article class="a4-sheet" aria-label="ใบคำแนะนำการใช้ยา Medabon ขนาด A4 หน้าเดียว">
      <!-- Header Banner -->
      <header class="sheet-header">
        <div class="header-left">
          <div class="header-kicker">เอกสารคำแนะนำสำหรับผู้รับบริการ · ใช้ภายใต้การดูแลของแพทย์เท่านั้น</div>
          <h1 id="sheet-main-title">วิธีใช้ชุดยา Medabon (เมดาบอน)</h1>
          <p class="header-sub">
            ประกอบด้วย <strong>Mifepristone 200 มก. (1 เม็ด)</strong> และ <strong>Misoprostol 200 มคก. (4 เม็ด)</strong>
          </p>
        </div>
        <div class="patient-name-box">
          <label class="patient-name-label" for="patient-name-input">ชื่อ-นามสกุลผู้รับบริการ</label>
          <input type="text" id="patient-name-input" class="patient-name-input no-print" data-field="patient_name" placeholder="กรอกชื่อ-นามสกุล" />
          <span class="patient-name-print print-only" id="patient-name-print">........................................</span>
        </div>
      </header>

      <!-- Row 1: Blister Pack Overview + Personal Schedule Box -->
      <section class="top-row">
        <!-- Blister Visual with Real Photos + Red Numbered Circles (1 & 2) -->
        <div class="box pack-box">
          <div class="pack-box-header">
            <div class="box-title" id="pack-box-title">ส่วนประกอบในแผงยา Medabon (5 เม็ด)</div>
            <div class="inline-brand-picker no-print" role="group" aria-label="เลือกชนิดแผงยา">
              <button type="button" class="inline-brand-btn active" data-pack-mode="medabon">Medabon</button>
              <button type="button" class="inline-brand-btn" data-pack-mode="misomife">Misomife-Fem</button>
            </div>
          </div>

          <div class="pack-layout" id="pack-layout">
            <!-- Medabon Annotated Photo -->
            <figure class="pack-photo-wrap" id="fig-medabon">
              <div class="annotated-pack ratio-medabon">
                <img id="medabon-photo" src="medabon-pack.jpg?v=2" alt="ภาพแผงยา Medabon แสดงวงกลมแดงหมายเลข 1 (Mifepristone 200 mg) และหมายเลข 2 (Misoprostol 200 mcg 4 เม็ด)" class="pack-photo" />
                <svg class="pack-overlay" viewBox="0 0 623 867" aria-hidden="true">
                  <!-- Circle 1: Mifepristone 200 mg (top) -->
                  <circle cx="298" cy="230" r="96" fill="rgba(224,36,36,0.06)" stroke="#E02424" stroke-width="15"/>
                  <circle cx="404" cy="144" r="46" fill="#E02424" stroke="#FFFFFF" stroke-width="6"/>
                  <text x="404" y="163" text-anchor="middle" fill="#FFFFFF" font-size="56" font-weight="700" font-family="sans-serif">1</text>
                  <!-- Group 2: Misoprostol 200 mcg x 4 (bottom) -->
                  <rect x="22" y="424" width="579" height="418" rx="46" fill="rgba(224,36,36,0.05)" stroke="#E02424" stroke-width="15"/>
                  <circle cx="311" cy="633" r="48" fill="#E02424" stroke="#FFFFFF" stroke-width="6"/>
                  <text x="311" y="653" text-anchor="middle" fill="#FFFFFF" font-size="58" font-weight="700" font-family="sans-serif">2</text>
                </svg>
              </div>
              <figcaption>แผงยา Medabon</figcaption>
            </figure>

            <!-- Misomife-Fem Annotated Photo -->
            <figure class="pack-photo-wrap" id="fig-misomife" hidden>
              <div class="annotated-pack ratio-misomife">
                <img id="misomife-photo" src="misomife-pack.jpg?v=1" alt="ภาพแผงยา Misomife-Fem Combo แสดงวงกลมแดงหมายเลข 1 (MIFE ตรงกลาง) และหมายเลข 2 (MISO 4 เม็ดที่มุม)" class="pack-photo" />
                <svg class="pack-overlay" viewBox="0 0 717 805" aria-hidden="true">
                  <!-- Circle 1: MIFE (center) -->
                  <circle cx="350" cy="390" r="116" fill="rgba(224,36,36,0.07)" stroke="#E02424" stroke-width="15"/>
                  <circle cx="460" cy="294" r="46" fill="#E02424" stroke="#FFFFFF" stroke-width="6"/>
                  <text x="460" y="313" text-anchor="middle" fill="#FFFFFF" font-size="56" font-weight="700" font-family="sans-serif">1</text>
                  <!-- 4 Red Circles 2: MISO (4 corners) -->
                  <circle cx="166" cy="140" r="100" fill="rgba(224,36,36,0.05)" stroke="#E02424" stroke-width="13"/>
                  <circle cx="250" cy="66" r="36" fill="#E02424" stroke="#FFFFFF" stroke-width="5"/>
                  <text x="250" y="81" text-anchor="middle" fill="#FFFFFF" font-size="44" font-weight="700" font-family="sans-serif">2</text>

                  <circle cx="542" cy="134" r="100" fill="rgba(224,36,36,0.05)" stroke="#E02424" stroke-width="13"/>
                  <circle cx="626" cy="66" r="36" fill="#E02424" stroke="#FFFFFF" stroke-width="5"/>
                  <text x="626" y="81" text-anchor="middle" fill="#FFFFFF" font-size="44" font-weight="700" font-family="sans-serif">2</text>

                  <circle cx="178" cy="656" r="100" fill="rgba(224,36,36,0.05)" stroke="#E02424" stroke-width="13"/>
                  <circle cx="262" cy="586" r="36" fill="#E02424" stroke="#FFFFFF" stroke-width="5"/>
                  <text x="262" y="601" text-anchor="middle" fill="#FFFFFF" font-size="44" font-weight="700" font-family="sans-serif">2</text>

                  <circle cx="536" cy="650" r="100" fill="rgba(224,36,36,0.05)" stroke="#E02424" stroke-width="13"/>
                  <circle cx="620" cy="582" r="36" fill="#E02424" stroke="#FFFFFF" stroke-width="5"/>
                  <text x="620" y="597" text-anchor="middle" fill="#FFFFFF" font-size="44" font-weight="700" font-family="sans-serif">2</text>
                </svg>
              </div>
              <figcaption>แผงยา Misomife-Fem Combo</figcaption>
            </figure>

            <div class="pack-visual">
              <div class="pack-item">
                <span class="red-num-badge" aria-hidden="true">1</span>
                <div class="pack-item-text">
                  <strong>Mifepristone 200 มก. (1 เม็ด)</strong>
                  <span>(MIFE) กลืนด้วยน้ำเปล่า เตรียมเยื่อบุมดลูก</span>
                </div>
              </div>
              <div class="pack-arrow">ใช้ยาชุดที่ 2 ตามวันเวลาที่แพทย์แนะนำ</div>
              <div class="pack-item">
                <span class="red-num-badge" aria-hidden="true">2</span>
                <div class="pack-item-text">
                  <strong>Misoprostol 200 มคก. × 4 เม็ด</strong>
                  <span>(MISO) อมใต้ลิ้น หรือ สอดช่องคลอด</span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Fillable Patient Schedule Box -->
        <div class="box schedule-box">
          <div class="box-title">ตารางเวลาใช้ยาของท่าน <span class="hint-print">(คลิกเลือกวันที่และเวลาได้)</span></div>
          <div class="fill-grid">
            <div class="fill-row">
              <span class="fill-label"><span class="mini-red-num">1</span> เม็ดที่ 1 (Mifepristone):</span>
              <div class="dt-group no-print">
                <div class="thai-picker-wrap dt-date">
                  <span class="thai-picker-display is-empty" id="dose1-date-display">เลือกวันที่</span>
                  <input type="date" id="dose1-date" class="thai-picker-native" aria-label="วันที่ทานยาเม็ดที่ 1" />
                </div>
                <div class="thai-picker-wrap dt-time">
                  <span class="thai-picker-display is-empty" id="dose1-time-display">เลือกเวลา</span>
                  <input type="time" id="dose1-time" class="thai-picker-native" aria-label="เวลาที่ทานยาเม็ดที่ 1" />
                </div>
              </div>
              <span class="print-dt-value print-only" id="dose1-print">วันที่ .................. เวลา ........ น.</span>
            </div>

            <div class="fill-row">
              <span class="fill-label"><span class="mini-red-num">2</span> ชุดที่ 2 (Misoprostol):</span>
              <div class="dt-group no-print">
                <div class="thai-picker-wrap dt-date">
                  <span class="thai-picker-display is-empty" id="dose2-date-display">เลือกวันที่</span>
                  <input type="date" id="dose2-date" class="thai-picker-native" aria-label="วันที่ใช้ยาชุดที่ 2" />
                </div>
                <div class="thai-picker-wrap dt-time">
                  <span class="thai-picker-display is-empty" id="dose2-time-display">เลือกเวลา</span>
                  <input type="time" id="dose2-time" class="thai-picker-native" aria-label="เวลาที่ใช้ยาชุดที่ 2" />
                </div>
              </div>
              <span class="print-dt-value print-only" id="dose2-print">วันที่ .................. เวลา ........ น.</span>
            </div>

            <div class="fill-row fill-row-methods">
              <span class="fill-label">วิธีใช้ยาชุดที่ 2 ที่แพทย์สั่ง:</span>
              <div class="method-checks">
                <label class="inline-check"><input type="checkbox" data-check="m_sublingual" /> <span>อมใต้ลิ้น</span></label>
                <label class="inline-check"><input type="checkbox" data-check="m_vaginal" /> <span>สอดช่องคลอด</span></label>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- Row 2: Step 1 -->
      <section class="step1-block">
        <div class="step1-head">
          <span class="step-tag">ขั้นตอนที่ 1</span>
          <h2>รับประทานยาเม็ดแรก: Mifepristone 200 มก. จำนวน 1 เม็ด</h2>
        </div>
        <div class="step1-main">
          <ul>
            <li><strong>กลืนพร้อมน้ำเปล่า 1 แก้ว</strong> (ก่อนหรือหลังอาหารก็ได้) จากนั้นสามารถใช้ชีวิตประจำวันได้ตามปกติ</li>
            <li>ส่วนใหญ่มักยังไม่มีอาการ หรือมีเลือดออกกะปริบกะปรอยได้เล็กน้อย <strong>และยังคงต้องใช้ยาชุดที่ 2 ตามกำหนด</strong></li>
            <li><strong>หากอาเจียนภายใน 1 ชั่วโมง</strong> หลังกลืนยาเม็ดแรก ให้ติดต่อแพทย์หรือสถานพยาบาลเพื่อประเมินการรับยาซ้ำ</li>
          </ul>
        </div>
      </section>

      <!-- Row 3: Step 2 (Reveal ONLY the selected method) -->
      <section class="step2-block">
        <div class="step2-head">
          <span class="step-tag step-tag-2">ขั้นตอนที่ 2</span>
          <h2>ใช้ยาชุดที่สอง: Misoprostol 200 มคก. จำนวน 4 เม็ด</h2>
          <div class="step2-picker no-print" role="group" aria-label="เลือกวิธีใช้ยาชุดที่ 2">
            <button type="button" class="step2-pick-btn" data-pick-method="m_sublingual">อมใต้ลิ้น</button>
            <button type="button" class="step2-pick-btn" data-pick-method="m_vaginal">สอดช่องคลอด</button>
          </div>
        </div>

        <div class="interval-callout step2-pre-note">
          <span class="interval-badge">ให้รับประทานยาตามแพทย์แนะนำ</span>
          <p>
            <strong>คำแนะนำก่อนใช้ยาชุดที่ 2:</strong> รับประทานยาตามวันและเวลาที่แพทย์กำหนด สามารถทานยาแก้ปวดตามแพทย์แนะนำ (เช่น <strong>ยาแก้ปวดท้องประจำเดือน</strong> หากไม่แพ้ยา หรือพาราเซตามอล) ล่วงหน้า 30–60 นาที เตรียมผ้าอนามัยแผ่นผืนใหญ่แบบกลางคืน น้ำดื่ม และพักในที่ส่วนตัว
          </p>
        </div>

        <!-- Prompt shown before selecting a method -->
        <div class="method-placeholder no-print" id="method-placeholder">
          กรุณาคลิกเลือกวิธีใช้ยาชุดที่ 2 (<strong>อมใต้ลิ้น</strong> หรือ <strong>สอดช่องคลอด</strong>) ด้านบน หรือในช่องตารางเวลา เพื่อให้ขั้นตอนและภาพประกอบปรากฏ
        </div>

        <!-- Method 1: Sublingual (hidden until selected) -->
        <div class="method-card method-card-single" id="card-m_sublingual" data-method-card="m_sublingual" hidden>
          <div class="method-card-head">
            <div>
              <h3>วิธีที่แพทย์สั่ง: อมใต้ลิ้น (Sublingual)</h3>
              <span>วางยา 4 เม็ดไว้ใต้ลิ้น อมค้างไว้ 30 นาที</span>
            </div>
          </div>
          <div class="method-single-sublingual">
            <figure class="method-img-wrap method-img-labeled">
              <img src="method-sublingual.jpg" alt="ภาพแสดงการวางยา 4 เม็ดไว้ใต้ลิ้น" class="method-img-lg" />
              <figcaption>วางยาทั้ง 4 เม็ดไว้ใต้ลิ้น</figcaption>
            </figure>
            <ol>
              <li><strong>ดื่มน้ำอย่างน้อย 1–2 แก้ว</strong> เพื่อให้ปากและลำคอชุ่มชื้นก่อนอมยา</li>
              <li>วางยา Misoprostol <strong>ทั้ง 4 เม็ดไว้ใต้ลิ้น</strong> ตามตำแหน่งในภาพ</li>
              <li>อมค้างไว้นิ่งๆ เป็นเวลา <strong>30 นาที</strong> <strong>ห้ามเคี้ยว ห้ามกลืนทันที</strong> และงดกินหรือดื่มระหว่างอม</li>
              <li>เมื่อครบ 30 นาที ให้ดื่มน้ำตามเพื่อกลืนเศษยาที่อาจยังละลายไม่หมดลงไปทั้งหมด</li>
            </ol>
          </div>
        </div>

        <!-- Method 2: Vaginal (hidden until selected) -->
        <div class="method-card method-card-single" id="card-m_vaginal" data-method-card="m_vaginal" hidden>
          <div class="method-card-head">
            <div>
              <h3>วิธีที่แพทย์สั่ง: สอดช่องคลอด (Vaginal)</h3>
              <span>นั่งชันเข่าสองข้าง สอดยา 4 เม็ดลึกสุดในช่องคลอด และนอนราบพัก 30 นาที</span>
            </div>
          </div>
          <div class="method-single-vaginal">
            <div class="vaginal-imgs-pair">
              <figure class="method-img-wrap method-img-labeled">
                <img src="method-vaginal.jpg" alt="ภาพแสดงท่านั่งชันเข่าสองข้างสำหรับสอดยาทางช่องคลอด" class="method-img-lg" />
                <figcaption>1. ท่านั่งชันเข่าสองข้าง</figcaption>
              </figure>
              <figure class="method-img-wrap method-img-labeled">
                <img src="method-vaginal-anatomy.jpg" alt="ภาพกายวิภาคแสดงตำแหน่งวางยา 4 เม็ดลึกในช่องคลอดชิดปากมดลูก" class="method-img-lg" />
                <figcaption>2. ตำแหน่งยา 4 เม็ดในช่องคลอด</figcaption>
              </figure>
            </div>
            <ol>
              <li>เข้าห้องน้ำปัสสาวะให้เรียบร้อย แล้วล้างมือและทำความสะอาดอวัยวะเพศด้วยน้ำสะอาด</li>
              <li><strong>นั่งชันเข่าสองข้าง</strong> ในท่าที่ถนัด ใช้นิ้วดันยาทีละเม็ดจนครบ <strong>4 เม็ด</strong> เข้าไปในช่องคลอดให้ลึกที่สุด</li>
              <li><strong>นอนราบพักอย่างน้อย 30 นาที</strong> เพื่อให้ยาละลายและดูดซึมโดยไม่หลุดออกมา</li>
              <li>หลังนอนพักครบ 30 นาที สามารถลุกเดินทำกิจวัตรเบาๆ ได้ตามปกติ</li>
            </ol>
          </div>
        </div>
      </section>

      <!-- Row 4: Normal Symptoms & Aftercare vs. Red Flags -->
      <section class="bottom-row">
        <!-- Normal Symptoms -->
        <div class="box normal-box">
          <div class="box-title-ok">อาการปกติหลังใช้ยา</div>
          <ul>
            <li><strong>เลือดออกและปวดเกร็งท้องน้อย:</strong> มักมีเลือดออกมากภายใน <strong>2 ชั่วโมงแรกหลังแท้ง</strong> พร้อมมีลิ่มเลือด จากนั้นเลือดจะค่อยๆ น้อยลง (อาจออกกะปริบกะปรอยได้ 1–2 สัปดาห์)</li>
            <li><strong>ผลข้างเคียงชั่วคราว:</strong> หนาวสั่น ไข้ต่ำ คลื่นไส้ อาเจียน หรือถ่ายเหลว มักหายเองภายใน 24 ชม.</li>
            <li><strong>การดูแล:</strong> ใช้ผ้าอนามัยแผ่นผืนใหญ่แบบกลางคืน (งดแบบสอด งดสวนล้างช่องคลอด งดแอลกอฮอล์)</li>
          </ul>
        </div>

        <!-- Red Flags -->
        <div class="box danger-box">
          <div class="box-title-danger">สัญญาณอันตราย — ต้องรีบไปโรงพยาบาลทันที</div>
          <ul>
            <li><strong>เลือดออกมากผิดปกติ:</strong> ชุ่มผ้าอนามัยแผ่นใหญ่ <strong>≥ 2 แผ่นต่อชั่วโมง ติดต่อกันเกิน 2 ชั่วโมง</strong></li>
            <li><strong>ปวดท้องรุนแรงมาก:</strong> ปวดไม่ทุเลาแม้ทานยาแก้ปวดแล้ว หรือปวดรุนแรงข้างใดข้างหนึ่ง</li>
            <li><strong>ไข้สูงเกิน 38°C</strong> หรือมีไข้/หนาวสั่นต่อเนื่องนานเกิน 24 ชม. หลังใช้ยา</li>
            <li><strong>เลือดหรือตกขาวมีกลิ่นเหม็นรุนแรง</strong> หรือมีอาการหน้ามืด วิงเวียน ใจสั่น จะเป็นลม</li>
            <li><strong>ไม่มีเลือดออกเลยภายใน 24–48 ชม.</strong> หลังใช้ยาชุดที่ 2 (ให้ติดต่อแพทย์ผู้ดูแลเพื่อประเมินซ้ำ)</li>
          </ul>
        </div>
      </section>

      <!-- Row 5: Post-medication Follow-up (Day 7 & Day 14 after Dose 2) -->
      <section class="followup-block">
        <div class="followup-head">
          <span class="step-tag step-tag-followup">การติดตามผล</span>
          <h2>การติดตามและตรวจยืนยันผลหลังใช้ยาชุดที่ 2 (7 วัน และ 14 วัน)</h2>
        </div>
        <div class="followup-confirm-note">
          โดยทั่วไป <strong>อาการแพ้ท้องและอาการตั้งครรภ์จะหายไปภายใน 1–2 วันหลังแท้ง</strong> แนะนำตรวจปัสสาวะติดตามผลหลังใช้ยาชุดที่ 2 ครบ <strong>7 วัน และ 14 วัน</strong> (หากอาการตั้งครรภ์ยังไม่ลดลงควรติดต่อแพทย์เพื่อตรวจประเมินซ้ำ)
        </div>
        <div class="followup-grid">
          <div class="followup-card">
            <div class="followup-card-top">
              <strong>ติดตามครั้งที่ 1 (ครบ 7 วันหลังใช้ยาชุดที่ 2)</strong>
              <div class="followup-date-row">
                <span>วันที่</span>
                <div class="thai-picker-wrap dt-date-full no-print">
                  <span class="thai-picker-display is-empty" id="followup-7d-date-display">เลือกวันที่</span>
                  <input type="date" id="followup-7d-date" class="thai-picker-native" aria-label="วันที่ติดตามผลครบ 7 วันหลังใช้ยาชุดที่ 2" />
                </div>
                <span class="print-dt-value print-only" id="followup-7d-print">................................................</span>
              </div>
            </div>
            <p>ตรวจปัสสาวะติดตามผล ประเมินปริมาณเลือด อาการปวดท้อง และสังเกตว่าอาการตั้งครรภ์ (แพ้ท้อง/คัดเต้านม) ลดลงหรือไม่</p>
          </div>

          <div class="followup-card">
            <div class="followup-card-top">
              <strong>ติดตามครั้งที่ 2 (ครบ 14 วันหลังใช้ยาชุดที่ 2)</strong>
              <div class="followup-date-row">
                <span>วันที่</span>
                <div class="thai-picker-wrap dt-date-full no-print">
                  <span class="thai-picker-display is-empty" id="followup-14d-date-display">เลือกวันที่</span>
                  <input type="date" id="followup-14d-date" class="thai-picker-native" aria-label="วันที่ติดตามผลครบ 14 วันหลังใช้ยาชุดที่ 2" />
                </div>
                <span class="print-dt-value print-only" id="followup-14d-print">................................................</span>
              </div>
            </div>
            <p>ตรวจปัสสาวะยืนยันผล ติดตามความสมบูรณ์ของการยุติการตั้งครรภ์ตามแพทย์นัด และวางแผนการคุมกำเนิด</p>
          </div>
        </div>
      </section>

      <!-- Footer Strip Inside A4 -->
      <footer class="sheet-footer sheet-footer-video">
        <div class="footer-clinic">
          <div class="clinic-brand">
            <strong>สถานพยาบาลผู้ดูแล: คลินิกหมอศุภโชค แก้งคร้อ</strong>
            <span class="clinic-sep" aria-hidden="true">·</span>
            <span class="clinic-line-wrap">
              <span>ติดต่อทาง LINE:</span>
              <span class="line-picker no-print" role="group" aria-label="เลือก LINE ID คลินิก">
                <button type="button" class="line-pick-btn active" data-line-id="@166oouft">@166oouft</button>
                <button type="button" class="line-pick-btn" data-line-id="@591ufnto">@591ufnto</button>
              </span>
              <strong class="print-only" id="clinic-line-print">@166oouft</strong>
            </span>
          </div>
          <span class="disclaimer-mini">* ห้ามใช้ยาหากสงสัยท้องนอกมดลูก หรือยังไม่ได้ถอดห่วงอนามัย (IUD)</span>
        </div>
        <!-- Shows only the clip for the chosen method; both when none is chosen yet -->
        <div class="video-links no-print">
          <a class="video-link" data-video-method="m_sublingual" href="video/sublingual.mp4" target="_blank" rel="noopener"><span aria-hidden="true">▶</span> ชมวิดีโอวิธีอมใต้ลิ้น</a>
          <a class="video-link" data-video-method="m_vaginal" href="video/vaginal.mp4" target="_blank" rel="noopener"><span aria-hidden="true">▶</span> ชมวิดีโอวิธีสอดช่องคลอด</a>
        </div>
      </footer>
    </article>
  </main>

  <!-- Private Patient Link Generator Modal (Clinic Side) -->
  <div id="link-modal" class="image-modal no-print" hidden role="dialog" aria-modal="true" aria-label="สร้างลิงก์ส่วนตัวเฉพาะคนไข้">
    <div class="image-modal-card link-modal-card">
      <div class="image-modal-head">
        <strong>สร้างลิงก์ส่วนตัวเฉพาะคนไข้ (ล็อกด้วยบัตรประชาชน + เบอร์โทร)</strong>
        <button type="button" id="close-link-modal" class="modal-close-btn" aria-label="ปิดหน้าต่าง">ปิด</button>
      </div>

      <div class="link-modal-body">
        <p class="link-modal-desc">
          ข้อมูลทั้งหมดบนหน้าเอกสาร (ชื่อผู้รับบริการ แผงยา วันเวลา วิธีใช้ยา และ LINE คลินิก) จะถูก<strong>เข้ารหัส (AES-256)</strong>
          คนไข้จะต้องกรอกเลขบัตรประชาชนและเบอร์โทรศัพท์ให้ตรงกันจึงจะเปิดดูเอกสารได้
        </p>

        <form id="patient-link-form" class="link-form">
          <div class="link-field">
            <label for="clinic-patient-id">เลขบัตรประชาชนคนไข้ (13 หลัก)</label>
            <input type="text" id="clinic-patient-id" inputmode="numeric" maxlength="17" autocomplete="off" placeholder="เช่น 1-2345-67890-12-3 หรือกรอก 13 หลักติดกัน" required />
          </div>

          <div class="link-field">
            <label for="clinic-patient-phone">เบอร์โทรศัพท์คนไข้ (9–10 หลัก)</label>
            <input type="tel" id="clinic-patient-phone" inputmode="numeric" maxlength="13" autocomplete="off" placeholder="เช่น 081-234-5678 หรือ 0812345678" required />
          </div>

          <p id="link-form-error" class="link-error" hidden role="alert"></p>

          <button type="submit" id="generate-link-btn" class="tool-btn tool-btn-accent link-submit-btn">
            เข้ารหัสและสร้างลิงก์สำหรับคนไข้
          </button>
        </form>

        <div id="generated-link-box" class="generated-link-box" hidden>
          <label class="generated-label" for="generated-link-url">ลิงก์เฉพาะคนไข้รายนี้ (พร้อมส่งทาง LINE):</label>
          <textarea id="generated-link-url" class="generated-url-text" rows="3" readonly></textarea>
          <div class="generated-actions">
            <button type="button" id="copy-link-btn" class="tool-btn tool-btn-accent">คัดลอกลิงก์</button>
            <button type="button" id="copy-line-msg-btn" class="tool-btn tool-btn-primary">คัดลอกข้อความพร้อมลิงก์ส่ง LINE</button>
            <a id="test-patient-link" href="#" target="_blank" rel="noopener noreferrer" class="tool-btn tool-btn-outline-dark">ทดสอบเปิดหน้าคนไข้</a>
          </div>
          <p id="copy-feedback" class="copy-feedback" hidden></p>
        </div>
      </div>
    </div>
  </div>

  <!-- Mobile Image Preview Modal (Fallback for Save to Photos) -->
  <div id="image-modal" class="image-modal no-print" hidden role="dialog" aria-modal="true" aria-label="บันทึกรูปภาพลงเครื่อง">
    <div class="image-modal-card">
      <div class="image-modal-head">
        <strong>บันทึกรูปภาพลง Photos / แอปรูปภาพ</strong>
        <button type="button" id="close-image-modal" class="modal-close-btn" aria-label="ปิดหน้าต่าง">ปิด</button>
      </div>
      <p class="image-modal-hint">แตะค้างที่รูปภาพด้านล่างแล้วเลือก <strong>"บันทึกลงแอปรูปภาพ" (Save to Photos)</strong> หรือกดปุ่มดาวน์โหลด</p>
      <div class="image-modal-body">
        <img id="exported-preview-img" alt="ตัวอย่างเอกสารคำแนะนำการใช้ยา A4" />
      </div>
      <div class="image-modal-actions">
        <a id="modal-download-link" class="tool-btn tool-btn-accent" download="medabon-guide-A4.png">ดาวน์โหลดไฟล์ PNG</a>
      </div>
    </div>
  </div>

  <script src="crypto-link.js"></script>
  <script src="html2canvas.min.js"></script>
  <script src="app.js?v=5"></script>
</body>
</html>
