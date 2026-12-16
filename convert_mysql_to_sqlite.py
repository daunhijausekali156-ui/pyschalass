"""
Script konversi MySQL dump -> SQLite compatible SQL
Cara pakai:
  python convert_mysql_to_sqlite.py input.sql output.sql
"""
import sys
import re

def convert(input_file, output_file):
    with open(input_file, 'r', encoding='utf-8', errors='ignore') as f:
        content = f.read()

    lines = content.splitlines()
    result = []
    skip = False

    for line in lines:
        # Skip MySQL-specific lines
        if any(line.startswith(x) for x in [
            '-- MySQL', '-- Host:', '-- Generation', '-- Server version',
            '/*!', 'SET SQL_MODE', 'SET time_zone', 'SET NAMES',
            'SET @', 'SET FOREIGN_KEY_CHECKS', 'SET UNIQUE_CHECKS',
            'SET character_set', 'SET collation', 'LOCK TABLES',
            'UNLOCK TABLES', 'SET AUTOCOMMIT',
        ]):
            continue

        # Skip ENGINE= lines
        if re.search(r'ENGINE\s*=', line, re.IGNORECASE):
            line = re.sub(r'\s*ENGINE\s*=\s*\w+.*$', ';', line, flags=re.IGNORECASE)

        # Remove AUTO_INCREMENT from column definitions
        line = re.sub(r'\s*AUTO_INCREMENT\s*=?\s*\d*', '', line, flags=re.IGNORECASE)
        line = line.replace('AUTO_INCREMENT', 'AUTOINCREMENT')

        # Convert data types
        line = re.sub(r'int\(\d+\)', 'INTEGER', line, flags=re.IGNORECASE)
        line = re.sub(r'tinyint\(\d+\)', 'INTEGER', line, flags=re.IGNORECASE)
        line = re.sub(r'bigint\(\d+\)', 'INTEGER', line, flags=re.IGNORECASE)
        line = re.sub(r'smallint\(\d+\)', 'INTEGER', line, flags=re.IGNORECASE)
        line = re.sub(r'mediumint\(\d+\)', 'INTEGER', line, flags=re.IGNORECASE)
        line = re.sub(r'\bDOUBLE\b', 'REAL', line, flags=re.IGNORECASE)
        line = re.sub(r'\bFLOAT\b', 'REAL', line, flags=re.IGNORECASE)
        line = re.sub(r'\bDECIMAL\([^)]+\)', 'REAL', line, flags=re.IGNORECASE)
        line = re.sub(r'\bLONGTEXT\b', 'TEXT', line, flags=re.IGNORECASE)
        line = re.sub(r'\bMEDIUMTEXT\b', 'TEXT', line, flags=re.IGNORECASE)
        line = re.sub(r'\bTINYTEXT\b', 'TEXT', line, flags=re.IGNORECASE)
        line = re.sub(r'\bLONGBLOB\b', 'BLOB', line, flags=re.IGNORECASE)
        line = re.sub(r'\bMEDIUMBLOB\b', 'BLOB', line, flags=re.IGNORECASE)
        line = re.sub(r'varchar\(\d+\)', 'TEXT', line, flags=re.IGNORECASE)
        line = re.sub(r'char\(\d+\)', 'TEXT', line, flags=re.IGNORECASE)
        line = re.sub(r'\bDATETIME\b', 'TEXT', line, flags=re.IGNORECASE)
        line = re.sub(r'\bTIMESTAMP\b', 'TEXT', line, flags=re.IGNORECASE)
        line = re.sub(r'\bDATE\b', 'TEXT', line, flags=re.IGNORECASE)

        # Remove CHARACTER SET / COLLATE / CHARSET
        line = re.sub(r'\s*CHARACTER SET \w+', '', line, flags=re.IGNORECASE)
        line = re.sub(r'\s*COLLATE\s+\w+', '', line, flags=re.IGNORECASE)
        line = re.sub(r'\s*DEFAULT CHARSET=\w+', '', line, flags=re.IGNORECASE)

        # Remove KEY definitions inside CREATE TABLE (keep PRIMARY KEY)
        if re.match(r'\s*(UNIQUE\s+)?KEY\s+', line, re.IGNORECASE) and 'PRIMARY' not in line.upper():
            continue

        # Remove backtick quoting (replace with plain)
        line = line.replace('`', '')

        result.append(line)

    # Write output
    with open(output_file, 'w', encoding='utf-8') as f:
        f.write('\n'.join(result))

    print(f"Done! Output written to: {output_file}")

if __name__ == '__main__':
    if len(sys.argv) < 3:
        print("Usage: python convert_mysql_to_sqlite.py input.sql output.sql")
        sys.exit(1)
    convert(sys.argv[1], sys.argv[2])
