$ErrorActionPreference='Stop'
$reportFile='D:\DoAn\DiaDiemTienIch\docs\Bao_cao_do_an_StartMap_TranQuocKhanh_16112026.docx'
$renderPdf='D:\DoAn\DiaDiemTienIch\docs\startmap-book-work\report.pdf'
$wordApp=$null
$reportDoc=$null
try {
    $wordApp=New-Object -ComObject Word.Application
    $wordApp.Visible=$false
    $wordApp.DisplayAlerts=0
    $reportDoc=$wordApp.Documents.Open($reportFile,$false,$false)
    $reportDoc.Fields.Update() | Out-Null
    foreach($toc in $reportDoc.TablesOfContents){$toc.Update()}
    foreach($toc in $reportDoc.TablesOfContents){
        $toc.Range.Font.Name='Times New Roman'
        $toc.Range.Font.Size=12
        $toc.Range.ParagraphFormat.SpaceBefore=0
        $toc.Range.ParagraphFormat.SpaceAfter=2
        $toc.Range.ParagraphFormat.LineSpacingRule=0
    }
    $reportDoc.Repaginate()
    foreach($toc in $reportDoc.TablesOfContents){$toc.UpdatePageNumbers()}
    $reportDoc.Save()
    $pageCount=$reportDoc.ComputeStatistics(2)
    $reportDoc.ExportAsFixedFormat($renderPdf,17)
    [pscustomobject]@{Pages=$pageCount;Contents=$reportDoc.TablesOfContents.Count;PDF=$renderPdf} | ConvertTo-Json -Compress
}
finally {
    if($null -ne $reportDoc){$reportDoc.Close(0)}
    if($null -ne $wordApp){$wordApp.Quit()}
}
