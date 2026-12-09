#!/usr/bin/env python
# coding: utf-8

# # MySQL → Excel (OneDrive/SharePoint) Sync Pipeline
# Sinkronisasi tabel contra_baut_list dari MySQL ke file Excel
# Mode: Timpa seluruh isi Sheet1 dengan data terbaru dari MySQL


# =============================================================================
# ## Import Library
# =============================================================================

import pandas as pd
import numpy as np
import mysql.connector
import os
import time
import subprocess
import shutil
import openpyxl
from openpyxl.styles import Font
from openpyxl.utils.dataframe import dataframe_to_rows
import win32com.client


# =============================================================================
# ## KONFIGURASI — Sesuaikan bagian ini
# =============================================================================

DB_CONFIG = {
    "host"    : "202.67.10.27",
    "user"    : "sply1427",
    "password": "SoLID12!@",
    "database": "sply1427_splice_board",
    "port"    : 3306
}

TABLE_NAME         = "contra_baut_list"
TARGET_FILE        = r"C:\Users\rifat\PT LINK NET TBK\NRO XL LM & FEEDER - SQL Database (1)\SQL Table\List BAUT.xlsx"
SHEET_NAME         = "Sheet1"
ONEDRIVE_SYNC_WAIT = 20              # Detik tunggu OneDrive sync


# =============================================================================
# ## STEP 1 — Kill Excel
# =============================================================================

def kill_excel():
    try:
        subprocess.run(["taskkill", "/f", "/im", "excel.exe"],
                       capture_output=True, check=False)
        print("  ✅ Excel process killed.")
    except Exception as e:
        print(f"  ⚠️  Tidak bisa kill Excel: {e}")


# =============================================================================
# ## STEP 2 — Fetch Data dari MySQL
# =============================================================================

def fetch_from_mysql(db_config, table):
    """Ambil semua data dari tabel MySQL. Returns DataFrame atau None."""
    print(f"\n📡 Fetch dari MySQL table '{table}'...")
    try:
        conn  = mysql.connector.connect(**db_config)
        query = f"SELECT * FROM `{table}`"
        print(f"  🔍 Query: {query}")
        df    = pd.read_sql(query, conn)
        conn.close()
        print(f"  ✅ Berhasil: {len(df)} baris, {len(df.columns)} kolom.")
        return df
    except Exception as e:
        print(f"  ❌ Gagal fetch MySQL: {e}")
        import traceback
        traceback.print_exc()
        return None


# =============================================================================
# ## STEP 3 — Timpa Sheet dengan Data Baru (Table & formula lain di sheet lain TIDAK tersentuh)
# =============================================================================

def overwrite_sheet(df, file_path, sheet_name):
    abs_path  = os.path.abspath(file_path)
    temp_path = abs_path.replace(".xlsx", "_TEMP_WRITE.xlsx")

    print(f"\n💾 Menimpa sheet '{sheet_name}' di file Excel...")

    # ✅ TAMBAHAN: Format kolom 'created' ke string "13-Mar-2026"
    date_columns = ["created"]
    for col in date_columns:
        if col in df.columns:
            df[col] = pd.to_datetime(df[col], errors="coerce").apply(
                lambda x: x.strftime("%d-%b-%Y").lstrip("0") if pd.notna(x) else None
            )
            print(f"  📅 Kolom '{col}' diformat ke '13-Mar-2026'")

    # Bersihkan nilai agar Excel-friendly
    def clean_val(val):    
        if val is None or (isinstance(val, float) and np.isnan(val)):
            return None
        elif isinstance(val, pd.Timestamp):
            return val.to_pydatetime() if not pd.isna(val) else None
        elif isinstance(val, (np.integer, np.int64, np.int32)):
            return int(val)
        elif isinstance(val, (np.floating, np.float64)):
            return float(val)
        elif isinstance(val, np.bool_):
            return bool(val)
        elif str(val) in ('nan', 'NaN', 'NaT', 'None'):
            return None
        return val

    try:
        # Load workbook existing agar sheet lain tetap utuh
        if os.path.exists(abs_path):
            wb = openpyxl.load_workbook(abs_path)
        else:
            # Jika file belum ada, buat baru
            wb = openpyxl.Workbook()
            if "Sheet" in wb.sheetnames:
                del wb["Sheet"]
            print("  ℹ️  File belum ada, membuat file baru.")

        # Hapus sheet lama, buat ulang di posisi yang sama
        if sheet_name in wb.sheetnames:
            sheet_idx = wb.sheetnames.index(sheet_name)
            del wb[sheet_name]
            ws = wb.create_sheet(sheet_name, sheet_idx)
            print(f"  🗑️  Sheet '{sheet_name}' lama dihapus, dibuat ulang.")
        else:
            ws = wb.create_sheet(sheet_name)
            print(f"  ➕ Sheet '{sheet_name}' dibuat baru.")

        # Tulis header
        headers = list(df.columns)
        ws.append(headers)

        # Bold header + freeze pane baris pertama
        for cell in ws[1]:
            cell.font = Font(bold=True)
        ws.freeze_panes = "A2"

        # Tulis data baris per baris
        for row in dataframe_to_rows(df, index=False, header=False):
            ws.append([clean_val(v) for v in row])

        # Simpan ke temp → atomic swap ke file asli
        wb.save(temp_path)
        wb.close()
        shutil.move(temp_path, abs_path)

        print(f"  ✅ Sheet berhasil ditimpa: {len(df)} baris ditulis.")
        return True

    except Exception as e:
        print(f"  ❌ Gagal menulis Excel: {e}")
        import traceback
        traceback.print_exc()
        if os.path.exists(temp_path):
            try:
                os.remove(temp_path)
            except:
                pass
        return False


# =============================================================================
# ## STEP 4 — Buka File via COM untuk Trigger OneDrive Sync
# =============================================================================

def trigger_onedrive_sync(file_path, wait_seconds=20):
    """
    Buka file Excel via COM (Excel.Application) agar OneDrive
    mendeteksi perubahan dan mengupload ke SharePoint.
    """
    print(f"\n☁️  Trigger OneDrive sync (buka file, tunggu {wait_seconds} detik)...")
    abs_path = os.path.abspath(file_path)
    xl = None
    try:
        kill_excel()
        time.sleep(2)

        xl = win32com.client.DispatchEx("Excel.Application")
        xl.Visible = False
        xl.DisplayAlerts = False
        wb = xl.Workbooks.Open(abs_path, ReadOnly=True)

        print(f"  ⏳ File terbuka, menunggu {wait_seconds} detik...")
        time.sleep(wait_seconds)

        wb.Close(SaveChanges=False)
        xl.Quit()
        print("  ✅ OneDrive sync berhasil dipicu.")

    except Exception as e:
        print(f"  ⚠️  Kendala saat trigger sync: {e}")
        import traceback
        traceback.print_exc()
    finally:
        if xl:
            try:
                xl.Quit()
            except:
                pass
            del xl
        kill_excel()
        time.sleep(3)


# =============================================================================
# ## MAIN
# =============================================================================

def main():
    print("=" * 60)
    print("  contra_baut_list → Excel (OneDrive/SharePoint) Pipeline")
    print(f"  Table MySQL : {TABLE_NAME}")
    print(f"  File Excel  : {TARGET_FILE}")
    print(f"  Sheet       : {SHEET_NAME} (ditimpa seluruhnya)")
    print("=" * 60)

    # STEP 1: Kill Excel
    print("\n🔪 STEP 1: Kill Excel...")
    kill_excel()
    time.sleep(2)

    # STEP 2: Fetch MySQL
    print("\n📡 STEP 2: Fetch data dari MySQL...")
    df = fetch_from_mysql(DB_CONFIG, TABLE_NAME)
    if df is None or df.empty:
        print("❌ GAGAL: Data MySQL kosong. Pipeline dihentikan.")
        return

    # STEP 3: Timpa sheet
    print("\n💾 STEP 3: Timpa Sheet1 di Excel...")
    success = overwrite_sheet(df, TARGET_FILE, SHEET_NAME)
    if not success:
        print("❌ GAGAL menulis Excel. Pipeline dihentikan.")
        return

    # STEP 4: Trigger OneDrive
    print("\n☁️  STEP 4: Trigger OneDrive sync ke SharePoint...")
    trigger_onedrive_sync(TARGET_FILE, ONEDRIVE_SYNC_WAIT)

    print("\n" + "=" * 60)
    print("  🎉 Pipeline selesai!")
    print(f"  📊 Total baris   : {len(df)}")
    print(f"  📋 Total kolom   : {len(df.columns)}")
    print(f"  💾 File          : {TARGET_FILE}")
    print("=" * 60)


if __name__ == "__main__":
    main()