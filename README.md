# Paykit - Fiscal Printer Driver (Tremol ZFP / FP-Moldova M1)
A robust PHP implementation of the Tremol ZFP protocol for fiscal printers, featuring a full driver, a containerized emulator, and an interactive testing tool.
## 🚀 Quick Start
1. **Start the Environment** (Driver & Emulator):
   ```bash
   docker-compose up -d --build
   ```
2. **Install Dependencies**:
   ```bash
   docker-compose exec driver composer install
   ```
3. **Run Emulator**:
   ```bash
   docker-compose exec driver php run.php
   ```

## 📝 Technical Specification
- **Protocol Layer**: Automated frame construction, XOR-based BCC calculation, and strict ETX position validation.
- **Hardware Simulation**: Full TCP-based emulator (port 9100) that maintains receipt states and simulates printer flags.
- **Safe Sale Flow**: Implements the mandatory sequence:
  - OpenFiscalReceipt (0x30)
  - RegisterSale (0x31)
  - Payment (0x35)
  - CloseFiscalReceipt (0x38)
- **Error Handling**: Human-readable error messages (e.g., "we cannot add item because receipt is closed") based on hardware status bits.

## 🧪 Testing Hardware Errors
You can simulate real-world hardware issues by modifying variables in the .env file:

- **PRINTER_PAPER_OUT=true** — Simulates "Out of Paper" state.
- **PRINTER_COVER_OPEN=true** — Simulates "Cover Open" state.
After changing .env, restart the emulator to apply changes:

```bash
docker-compose restart emulator
```

## 📂 Project Structure
- **src/common**: Core protocol logic, status models, and PHP Attributes for command mapping.
- **src/driver**: Specific implementation of the Tremol ZFP driver for Moldova M1.
- **src/fp-m1-emulator**: TCP Server simulating physical fiscal hardware logic.

![Interactive Tester Demo](driver-dialog.png)
