<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Surat Jalan - CA-226100001</title>
  <style>
    @page {
      size: A4 landscape;
      margin: 8mm;
    }

    * { box-sizing: border-box; }

    body {
      margin: 0;
      background: #dfe3e8;
      color: #111;
      font-family: Arial, Helvetica, sans-serif;
      font-size: 13px;
    }

    .sheet {
      width: 281mm;
      min-height: 194mm;
      margin: 12px auto;
      padding: 6mm 7mm 4mm;
      background: #fff;
      position: relative;
    }

    .top {
      display: grid;
      grid-template-columns: 41% 38% 21%;
      align-items: start;
      min-height: 31mm;
    }

    .brand {
      display: flex;
      gap: 10px;
      align-items: flex-start;
    }

    .brand-logo {
      width: 64px;
      height: 64px;
      object-fit: contain;
    }

    .company-name {
      font-size: 16px;
      font-weight: 700;
      margin-bottom: 1px;
      letter-spacing: .2px;
    }

    .company-address {
      line-height: 1.35;
      font-size: 12px;
    }

    .document-title {
      text-align: center;
      padding-top: 8mm;
      font-size: 21px;
      font-weight: 800;
      letter-spacing: 1px;
    }

    .document-title small {
      display: block;
      margin-top: 5mm;
      font-size: 12px;
      font-weight: 700;
    }

    .document-meta {
      text-align: right;
      font-size: 12px;
      line-height: 1.55;
    }

    .document-meta .revision {
      display: block;
      margin-bottom: 8mm;
      font-weight: 700;
      color: #4b4b4b;
    }

    .details {
      display: grid;
      grid-template-columns: 50% 50%;
      margin-top: 0;
    }

    .left-details {
      display: grid;
      grid-template-columns: 38mm 1fr;
      row-gap: 2px;
    }

    .right-details {
      display: grid;
      grid-template-columns: 29mm 50mm 23mm 1fr;
      row-gap: 2px;
      align-content: start;
    }

    .right-details .address {
      grid-column: span 3;
    }

    .fsc-certificate {
      grid-column: 1 / -1;
      font-weight: bold;
    }

    .label { font-weight: 700; }
    .address {
      line-height: 1.35;
      white-space: pre-line;
    }

    .transport {
      display: grid;
      grid-template-columns: 50% 50%;
      margin-top: 4mm;
      margin-bottom: 2mm;
    }

    .transport-left {
      display: grid;
      grid-template-columns: 38mm 1fr;
    }

    .certificate {
      text-align: right;
      line-height: 1.5;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    .items {
      table-layout: fixed;
      border-top: 1.5px solid #111;
      border-bottom: 1.5px solid #111;
    }

    .items th,
    .items td {
      height: 7mm;
      padding: 1.5mm 2mm;
      text-align: left;
      border: 0;
    }

    .items thead {
      border-bottom: 1px solid #111;
    }

    .items th {
      font-weight: 700;
    }

    .items tbody {
      height: 38mm;
      vertical-align: top;
    }

    .items tbody .items-spacer {
      height: 100%;
    }

    .items tbody .items-spacer td {
      height: auto;
      padding: 0;
    }

    .items th:nth-child(1), .items td:nth-child(1) { width: 49%; }
    .items th:nth-child(2), .items td:nth-child(2) { width: 29%; }
    .items th:nth-child(3), .items td:nth-child(3) { width: 10%; text-align: right; }
    .items th:nth-child(4), .items td:nth-child(4) { width: 12%; text-align: left; }

    .items tfoot td {
      height: 9mm;
      border-top: 1.5px solid #111;
      font-weight: 700;
    }

    .footer {
      display: grid;
      grid-template-columns: 22% 18% 18% 19% 23%;
      align-items: start;
      margin-top: 3mm;
      text-align: center;
    }

    .footer .bottom-left {
      text-align: left;
    }

    .footer .receive {
      grid-column: 5;
    }

    .signature-line {
      display: grid;
      grid-template-columns: 22% 18% 18% 19% 23%;
      margin-top: 10mm;
      min-height: 17mm;
      text-align: center;
    }

    .copy-labels {
      display: grid;
      grid-template-columns: 22% 18% 18% 19% 23%;
      margin-top: 1mm;
      text-align: center;
      font-size: 11px;
    }

    .copy-labels span {
      border: 1.5px solid #111;
      display: inline-block;
      width: fit-content;
      margin: auto;
      padding: 1px 5px;
    }

    .print-actions {
      position: fixed;
      right: 16px;
      top: 16px;
      z-index: 10;
    }

    .print-actions button {
      border: 0;
      border-radius: 4px;
      background: #1f4f79;
      color: #fff;
      padding: 9px 14px;
      cursor: pointer;
      font-weight: 700;
    }

    @media print {
      body { background: #fff; }
      .sheet {
        width: 281mm;
        min-height: 194mm;
        margin: 0;
        padding: 4mm 5mm 2mm;
      }
      .print-actions { display: none; }
    }
  </style>
</head>
<body>
  <div class="print-actions">
    <button type="button" onclick="window.print()">Cetak Surat Jalan</button>
  </div>

  <main class="sheet">
    <section class="top">
      <div class="brand">
        <img class="brand-logo" src="/images/logo spa 1.png" alt="PT. Sarana Packaging Agrapana">
        <div>
          <div class="company-name">PT. SARANA PACKAGING AGRAPANA</div>
          <div class="company-address">
            Factory : Jl. Raya Lamongan-Mantup Km 16,4.
            <br>Lamongan 62282
            <br><br>Office : Jl. Kupang Baru No. 27 Lantai 11 Surabaya
          </div>
        </div>
      </div>

      <div class="document-title">
        SURAT JALAN
        <small>Tanggal &nbsp;&nbsp;&nbsp; : &nbsp;24/10/2026</small>
      </div>

      <div class="document-meta">
        <span class="revision">Revisi ke-1</span>
        HAL : 1 of 1
      </div>
    </section>

    <section class="details">
      <div class="left-details">
        <div class="label">Nama Langganan</div><div>: USAHA SEHATI JAYA</div>
        <div class="label">Kontrak</div><div>: SPA/143/10/2026</div>
        <div class="label">PO</div><div>: POBKU26090007</div>
        <div class="label">Alamat</div><div class="address">: JL ZAMHURI, 29-31, RUNGKUT TENGAH,
GUNUNG ANYAR, KOTA SURABAYA, JAWA
TIMUR, 60293</div>
      </div>

      <div class="right-details">
        <div class="label">Surat jalan</div><div>: CA-226100001</div>
        <div class="label">No. MO</div><div>: ML-226100001</div>
        <div class="label">Expedisi</div><div>: NABILA TRANS</div>
        <div class="label">No. pol</div><div>: L1234UG</div>
        <div class="label" style="margin-bottom: 10px;">Kirim ke</div><div class="address" style="margin-bottom: 10px;">: JL ZAMHURI, 29-31, RUNGKUT TENGAH,
            GUNUNG ANYAR, KOTA SURABAYA, JAWA
            TIMUR, 60293</div>
        <div class="fsc-certificate">Product claimed as FSC Recycled 100%</div>
        <div class="fsc-certificate">FSC Certificate code : SCS-FM/COC-008963</div>
        <div class="fsc-certificate">Valid from 01/01/2026 to 31/12/2026</div>
      </div>

    </section>

    <section class="transport">
      <div class="transport-left">
        <div class="label">Diangkut dengan</div>
        <div>: WB</div>
      </div>
    </section>

    <table class="items">
      <thead>
        <tr>
          <th>Kode Barang &nbsp;&nbsp;&nbsp; Jenis Barang</th>
          <th>Jenis</th>
          <th>Pcs</th>
          <th>Sat</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>LBF.01.01.S20.68900.001 &nbsp; BOX GOPEK 1000 (60 PACK)</td>
          <td>BOX B1</td>
          <td>{{ number_format($quantity, 2, '.', ',') }}</td>
          <td>{{ number_format($unit, 2, '.', ',') }}</td>
        </tr>
        <tr class="items-spacer" aria-hidden="true"><td colspan="4"></td></tr>
      </tbody>
      <tfoot>
        <tr>
          <td style="border:0"></td>
          <td style="border:0"></td>
          <td style="text-align:right">Total :</td>
          <td>{{ number_format($totalOther, 2, '.', ',') }} &nbsp;&nbsp; {{ number_format($totalQuantity, 2, '.', ',') }}</td>
        </tr>
      </tfoot>
    </table>

    <section class="footer">
      <div class="bottom-left">FR-EKS-02 REV 01</div>
      <div>Gudang</div>
      <div>Ekspedisi</div>
      <div>Ka. Administrasi</div>
      <div>Pengangkutan</div>
      <div class="receive">Barang telah diterima<br>dalam keadaan baik &amp; benar</div>
    </section>

    <div class="signature-line">
      <div>( &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; )</div>
      <div>( &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; )</div>
      <div>( &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; )</div>
      <!-- <div>( &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; )</div>
      <div>( &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; )</div> -->
    </div>

    <div class="copy-labels">
      <div></div>
      <div><span>PUTIH : FINANCE</span></div>
      <div><span>MERAH : ARSIP</span></div>
      <div><span>KUNING : CUSTOMER</span></div>
      <div><span>HIJAU : ACCOUNTING</span></div>
    </div>
  </main>
</body>
</html>
