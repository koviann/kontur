<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="1.0" xmlns:xsl="http://www.w3.org/1999/XSL/Transform">
<xsl:output method="html" encoding="UTF-8" indent="yes"/>
<xsl:template match="/schedule">
  <div class="xsl-wrap">
    <style>.xsl-wrap{font-family:Georgia,serif;color:#1B1712;background:#F4F0E8;padding:24px;border:1px solid #D9D0BE;border-radius:4px;overflow-x:auto}.xsl-wrap table{width:100%;min-width:680px;border-collapse:collapse;font-size:14px;font-family:Verdana,sans-serif}.xsl-wrap th{font-family:Consolas,monospace;text-transform:uppercase;letter-spacing:.14em;font-size:11px;text-align:left;border-bottom:2px solid #1B1712;padding:10px 8px;color:#5A5348}.xsl-wrap td{border-bottom:1px solid #D9D0BE;padding:10px 8px}.xsl-wrap tr:hover td{background:#EAE4D7}.xsl-head{display:flex;justify-content:space-between;align-items:baseline;gap:14px;flex-wrap:wrap;margin-bottom:14px}.xsl-head h2{margin:0;font-size:26px;font-weight:400}.xsl-upd{font-family:Consolas,monospace;font-size:11px;color:#8C8474}</style>
    <div class="xsl-head"><h2>Расписание · <xsl:value-of select="@studio"/></h2><span class="xsl-upd">обновлено: <xsl:value-of select="@updated"/> · записей: <xsl:value-of select="count(session)"/></span></div>
    <table><thead><tr><th>День</th><th>Время</th><th>Мастер</th><th>Стиль</th><th>Формат</th><th>Мест</th><th>Стоимость</th></tr></thead>
      <tbody><xsl:for-each select="session"><xsl:sort select="@day" data-type="number"/><xsl:sort select="start"/><tr><td><xsl:value-of select="@dayName"/></td><td><xsl:value-of select="start"/>–<xsl:value-of select="end"/></td><td><xsl:value-of select="master"/></td><td><xsl:value-of select="style"/></td><td><xsl:value-of select="kind"/></td><td><xsl:value-of select="seats"/></td><td><xsl:value-of select="price"/></td></tr></xsl:for-each></tbody>
    </table>
  </div>
</xsl:template>
</xsl:stylesheet>