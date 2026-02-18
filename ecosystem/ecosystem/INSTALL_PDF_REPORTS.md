# PDF Report Generation Setup Instructions

## Required Library: TCPDF

The PDF report generation requires the TCPDF library. Follow these steps to install it:

### Method 1: Manual Download (Recommended)

1. **Download TCPDF:**
   - Go to: https://github.com/tecnickcom/TCPDF/releases
   - Download the latest version (ZIP file)

2. **Extract to your project:**
   - Extract the ZIP file
   - Copy the `tcpdf` folder to: `C:\xampp\htdocs\ecosystem\`
   - Final path should be: `C:\xampp\htdocs\ecosystem\tcpdf\`

3. **Verify installation:**
   - Check that file exists: `C:\xampp\htdocs\ecosystem\tcpdf\tcpdf.php`

### Method 2: Composer (if you have Composer installed)

```bash
cd C:\xampp\htdocs\ecosystem
composer require tecnickcom/tcpdf
```

## How to Use

1. **Generate a Report:**
   - Login as admin
   - Click "Generate Reports" in Quick Actions
   - Select options:
     - Report Type
     - Date Range  
     - Building
     - Sections
   - Click "Download PDF Report"

2. **PDF will automatically download:**
   - Filename format: `Energy_Report_[Type]_[DateTime].pdf`
   - Professional layout with real data
   - Print-ready format

## Features

- ✅ Real-time data from energymonitor table
- ✅ Daily breakdown tables
- ✅ Summary statistics
- ✅ Professional PDF layout
- ✅ No database storage needed
- ✅ Direct download

## Troubleshooting

**Error: "require_once('tcpdf/tcpdf.php'): Failed to open stream"**
- Solution: Install TCPDF library (see above)

**PDF is blank or has errors:**
- Check that energymonitor table has data
- Verify building table has entries
- Check PHP error logs

**Download doesn't start:**
- Disable popup blocker
- Check browser download settings
- Try different browser

## File Structure

```
ecosystem/
├── generate_report.php (PDF generation script)
├── admindashboard.php (modal form)
├── tcpdf/ (TCPDF library folder)
│   ├── tcpdf.php
│   └── ... (other TCPDF files)
```

## Alternative: HTML Reports (No TCPDF needed)

If you cannot install TCPDF, you can modify `generate_report.php` to output HTML instead of PDF. The report will still be viewable and printable, just not as a direct PDF download.
