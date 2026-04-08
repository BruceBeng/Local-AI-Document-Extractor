# 📄 Local AI Document Extractor

A high-performance, AI-powered document extraction system built with Laravel 12 and React. This system automates the process of extracting structured data from various file formats, including scanned PDFs and images, using Local AI and OCR.

---

## 🚀 Features

- **Multi-Format Support**: Process PDF, DOCX, XLSX, CSV, and common image formats (PNG, JPG, BMP).
- **Intelligent OCR**: Automated text extraction from scanned documents using Tesseract OCR.
- **PDF Rasterization**: High-resolution PDF-to-Image conversion via Ghostscript for superior OCR accuracy.
- **Local AI Processing**: Data mapping and extraction powered by Ollama (Local LLM), ensuring data privacy and zero API costs.
- **Real-time Processing**: Background job processing with progress tracking.
- **Modern UI**: Sleek, responsive interface built with React and Tailwind CSS 4.

---

## 🛠️ System Stack

| Component | Technology |
| :--- | :--- |
| **Backend** | Laravel 12 (PHP 8.2+) |
| **Frontend** | React, Vite, Axios |
| **Styling** | Tailwind CSS 4 |
| **Database** | PostgreSQL |
| **AI Engine** | Ollama (Local LLM) |
| **OCR Engine** | Tesseract OCR |
| **PDF Utility** | Ghostscript |

---

## 📋 Prerequisites

Ensure you have the following installed on your system:

- **PHP 8.2+** & **Composer**
- **Node.js** & **npm**
- **PostgreSQL**
- **Ollama**: [Download Ollama](https://ollama.com/)
- **Tesseract OCR**: [Install Tesseract](https://github.com/UB-Mannheim/tesseract/wiki)
- **Ghostscript**: [Download Ghostscript](https://ghostscript.com/releases/gsdnld.html)

---

## 🔧 Installation & Setup

Follow these steps to get the system running locally:

### 1. Clone the Repository
```bash
git clone <repository-url>
cd document-data-extractor
```

### 2. Environment Configuration
Copy the template environment file:
```bash
cp .env.example .env
```
Update the following keys in your `.env` file:
- **Database**: `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- **OCR Binaries**:
  ```env
  TESSERACT_BIN_PATH="C:\Program Files\Tesseract-OCR\tesseract.exe"
  GHOSTSCRIPT_BIN_PATH="C:\Program Files\gs\gs10.02.1\bin\gswin64c.exe"
  ```
- **Local AI**:
  ```env
  LOCAL_AI_BASE_URL="http://localhost:11434/v1"
  LLM_MODEL="llama3.1:8b"
  ```

### 3. Automated Setup
Run the built-in setup command to install dependencies, generate keys, and run migrations:
```bash
composer run setup
```

### 4. Prepare the AI Model
Ensure Ollama is running and pull the required model:
```bash
ollama pull llama3.1:8b
```

---

## 💻 Running the Application

Start all required services (Server, Queue, Vite) using a single command:
```bash
composer run dev
```

Visit `http://localhost:8000` to start extracting data!

---

## 📝 License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).


---

<p align="left">
  <b>Developed by Brubeng</b><br>
  <i>Version 1.0.0</i>
</p>
