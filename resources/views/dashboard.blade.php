<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Local AI Document Extractor</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .glass { background: rgba(255, 255, 255, 0.7); backdrop-filter: blur(10px); }
        .dark-mode { background-color: #0f172a; color: #f8fafc; }
        @keyframes pulse-soft {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
        .anim-pulse { animation: pulse-soft 2s cubic-bezier(0.4, 0, 0.6, 1) infinite; }
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: #0f172a; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #334155; border-radius: 10px; }
    </style>
</head>
<body class="bg-slate-50 min-h-screen text-slate-900 transition-colors duration-500">
    <div class="max-w-[90%] mx-auto px-4 py-12">
        <!-- Header -->
        <header class="mb-12 text-center">
            <h1 class="text-4xl font-extrabold tracking-tight text-slate-900 mb-2 text-transparent bg-clip-text bg-gradient-to-r from-indigo-600 to-violet-600">Local AI Document Extractor</h1>
            <p class="text-slate-500 text-lg">Privacy-First Document Intelligence Powered by Local AI</p>
        </header>

        <!-- Main Content -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Left Column: Upload -->
            <div class="lg:col-span-1">
                <div class="bg-white p-6 rounded-3xl shadow-xl shadow-slate-200/50 border border-slate-100 glass sticky top-8">
                    <h2 class="text-xl font-semibold mb-6 flex items-center text-slate-800">
                        <div class="p-2 bg-indigo-50 rounded-lg mr-3">
                            <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                        </div>
                        Upload Document
                    </h2>
                    <form id="uploadForm" class="space-y-4">
                        <div class="border-2 border-dashed border-slate-200 rounded-2xl p-10 text-center hover:border-indigo-400 hover:bg-indigo-50/30 transition-all cursor-pointer group" onclick="document.getElementById('fileInput').click()">
                            <input type="file" id="fileInput" class="hidden" accept=".pdf,.docx,.doc,.xlsx,.xls,.csv,.txt,.png,.jpg,.jpeg">
                            <div class="text-slate-400 group-hover:text-indigo-500 transition-colors">
                                <svg class="w-16 h-16 mx-auto mb-4 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                <span id="fileName" class="text-sm font-semibold">Select document</span>
                                <p class="text-xs mt-2 text-slate-400">PDF, Word, Excel, Images (Max 10MB)</p>
                            </div>
                        </div>

                        <!-- Extraction Schema -->
                        <div class="space-y-2">
                            <label class="text-xs font-bold text-slate-500 uppercase tracking-widest flex items-center">
                                <svg class="w-3.5 h-3.5 mr-1.5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"></path></svg>
                                Extraction Schema (JSON)
                            </label>
                            <textarea id="schemaInput" rows="8" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-4 text-xs font-mono text-slate-700 focus:border-indigo-400 focus:ring-1 focus:ring-indigo-400 outline-none transition-all custom-scrollbar" placeholder='{"field": "type"}'>{
    "document_type": "string",
    "entities": [
        {
            "name": "string",
            "type": "string",
            "attributes": {}
        }
    ],
    "sections": [
        {
            "title": "string",
            "content_summary": "string",
            "key_points": [ "string" ]
        }
    ]
}</textarea>
                        </div>

                        <!-- Extraction Rules -->
                        <div class="space-y-4 pt-2">
                            <div class="flex justify-between items-center">
                                <label class="text-xs font-bold text-slate-500 uppercase tracking-widest flex items-center">
                                    <svg class="w-3.5 h-3.5 mr-1.5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path></svg>
                                    AI Guidelines & Rules
                                </label>
                                <button type="button" onclick="addRuleRow()" class="text-[10px] font-bold text-indigo-600 hover:text-indigo-700 uppercase tracking-tight flex items-center border border-indigo-100 px-2 py-1 rounded-lg hover:bg-indigo-50 transition-all">
                                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                                    Add Rule
                                </button>
                            </div>
                            <div id="rulesContainer" class="space-y-2">
                                <!-- Rules rows injected here -->
                                <div class="rule-row flex items-center space-x-2">
                                    <input type="text" placeholder="e.g. Always format dates as YYYY-MM-DD" class="flex-1 bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-xs focus:border-indigo-400 outline-none transition-all">
                                    <button type="button" onclick="removeRuleRow(this)" class="p-2 text-slate-300 hover:text-rose-500 transition-colors">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <button type="submit" id="uploadBtn" class="w-full bg-slate-900 text-white font-bold py-4 rounded-2xl hover:bg-black transition-all shadow-lg shadow-slate-200 flex justify-center items-center group">
                            <span>Process Document</span>
                            <svg class="w-5 h-5 ml-2 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Right Column: Documents List -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Documents Table -->
                <div class="bg-white rounded-3xl shadow-xl shadow-slate-200/50 border border-slate-100 overflow-hidden">
                    <div class="p-8 border-b border-slate-50 flex justify-between items-center bg-white/50 backdrop-blur-sm">
                        <h2 class="text-xl font-bold text-slate-800">Extraction Queue</h2>
                        <button onclick="fetchDocuments()" class="p-2 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-xl transition-all">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                        </button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-slate-50/50 text-slate-500 text-[10px] uppercase font-bold tracking-widest border-b border-slate-50">
                                <tr>
                                    <th class="px-8 py-5">Document</th>
                                    <th class="px-8 py-5">Status & Progress</th>
                                    <th class="px-8 py-5">Date</th>
                                    <th class="px-8 py-5 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="documentList" class="divide-y divide-slate-50">
                                <!-- JS Populated -->
                                <tr><td colspan="4" class="px-8 py-20 text-center text-slate-400 font-medium">Loading documents...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Result Modal Overlay -->
                <div id="resultModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 hidden">
                    <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" onclick="closeModal()"></div>
                    
                    <div class="bg-white border border-slate-200 rounded-3xl shadow-2xl w-full max-w-[90%] h-[85vh] flex flex-col relative z-10 overflow-hidden transform transition-all scale-100">
                        <!-- Modal Header -->
                        <div class="px-8 py-6 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                            <div>
                                <h3 class="text-xl font-bold text-slate-900 flex items-center">
                                    <div class="p-2 bg-indigo-600/10 rounded-lg mr-3">
                                        <svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                    </div>
                                    Extraction Review
                                </h3>
                                <p id="modalDocName" class="text-slate-500 text-xs mt-1 font-mono"></p>
                            </div>
                            <div class="flex items-center space-x-3">
                                 <button id="copyBtn" class="flex items-center space-x-2 bg-white hover:bg-slate-50 text-slate-600 hover:text-slate-900 px-4 py-2.5 rounded-xl text-xs font-bold transition-all border border-slate-200 shadow-sm">
                                     <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"></path></svg>
                                     <span>Copy JSON</span>
                                 </button>
                                 <button id="downloadBtn" class="flex items-center space-x-2 bg-indigo-600 hover:bg-indigo-700 text-white px-5 py-2.5 rounded-xl text-xs font-bold transition-all shadow-lg shadow-indigo-600/20">
                                     <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                     <span>Export</span>
                                 </button>
                                 <button onclick="closeModal()" class="ml-4 p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg transition-colors">
                                     <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                 </button>
                            </div>
                        </div>
                        
                        <!-- Modal Body -->
                        <div class="flex-1 overflow-auto bg-white p-10 custom-scrollbar border-y border-slate-100">
                            <pre id="jsonContent" class="text-slate-700 text-sm leading-relaxed font-mono whitespace-pre-wrap"></pre>
                        </div>

                        <!-- Modal Footer -->
                        <div class="px-8 py-5 border-t border-slate-50 bg-slate-50/50 flex items-center justify-between">
                            <div class="text-[10px] text-slate-400 font-bold uppercase tracking-widest">
                                Output validated against Extraction Schema V1.0
                            </div>
                            <div class="flex space-x-2">
                                <span class="px-3 py-1.5 bg-emerald-100 text-emerald-700 text-[10px] font-bold uppercase tracking-widest rounded-lg border border-emerald-200">JSON Valid</span>
                                <span class="px-3 py-1.5 bg-indigo-100 text-indigo-700 text-[10px] font-bold uppercase tracking-widest rounded-lg border border-indigo-200">Schema Applied</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer Signature -->
        <footer class="mt-16 pt-8 border-t border-slate-100 flex flex-col md:flex-row justify-between items-center text-slate-400">
            <div class="mb-4 md:mb-0">
                <p class="text-xs font-bold uppercase tracking-widest">© 2026 Local AI Document Extractor</p>
            </div>
            <div class="flex items-center space-x-6">
                <div class="text-right">
                    <p class="text-sm font-bold text-slate-600">Developed by Brubeng</p>
                    <p class="text-[10px] font-medium uppercase tracking-tighter">System Version 1.0.0</p>
                </div>
                <div class="h-8 w-px bg-slate-100 hidden md:block"></div>
                <a href="https://www.linkedin.com/in/otsile-otshabeng-44855818a/" target="_blank" class="flex items-center space-x-2 text-indigo-600/50 hover:text-indigo-600 transition-colors">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M19 0h-14c-2.761 0-5 2.239-5 5v14c0 2.761 2.239 5 5 5h14c2.762 0 5-2.239 5-5v-14c0-2.761-2.238-5-5-5zm-11 19h-3v-11h3v11zm-1.5-12.268c-.966 0-1.75-.79-1.75-1.764s.784-1.764 1.75-1.764 1.75.79 1.75 1.764-.783 1.764-1.75 1.764zm13.5 12.268h-3v-5.604c0-3.368-4-3.113-4 0v5.604h-3v-11h3v1.765c1.396-2.586 7-2.777 7 2.476v6.759z"/></svg>
                </a>
            </div>
        </footer>
    </div>

    <!-- Scripts -->
    <script>
        const fileInput = document.getElementById('fileInput');
        const fileNameDisp = document.getElementById('fileName');
        const uploadForm = document.getElementById('uploadForm');
        const uploadBtn = document.getElementById('uploadBtn');
        const documentList = document.getElementById('documentList');

        fileInput.onchange = (e) => {
            if (e.target.files.length > 0) {
                fileNameDisp.textContent = e.target.files[0].name;
            }
        };

        async function fetchDocuments() {
            try {
                const response = await fetch('/api/documents');
                const documents = await response.json();
                renderDocuments(documents);
            } catch (error) {
                console.error('Error fetching documents:', error);
            }
        }

        function renderDocuments(documents) {
            if (documents.length === 0) {
                documentList.innerHTML = '<tr><td colspan="4" class="px-8 py-20 text-center text-slate-400 font-medium whitespace-nowrap">No documents in queue. Upload one to start.</td></tr>';
                return;
            }

            documentList.innerHTML = documents.map(doc => `
                <tr class="hover:bg-slate-50/80 transition-all border-b border-slate-50 group">
                    <td class="px-8 py-6">
                        <div class="font-bold text-slate-700 truncate max-w-[200px]" title="${doc.filename}">${doc.filename}</div>
                    </td>
                    <td class="px-8 py-6 min-w-[240px]">
                        <div class="flex flex-col space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="px-3 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider ${getStatusClass(doc.status)}">
                                    ${doc.status}
                                </span>
                                ${doc.status === 'processing' ? `
                                    <span class="text-[10px] font-bold text-indigo-600">${doc.progress}%</span>
                                ` : ''}
                            </div>
                            ${doc.status === 'processing' ? `
                                <div class="w-full bg-slate-100 h-1.5 rounded-full overflow-hidden">
                                    <div class="bg-indigo-600 h-full transition-all duration-700" style="width: ${doc.progress}%"></div>
                                </div>
                            ` : ''}
                            ${doc.error_message ? `
                                <p class="text-[10px] text-rose-500 font-medium truncate max-w-[200px]">${doc.error_message}</p>
                            ` : ''}
                        </div>
                    </td>
                    <td class="px-8 py-6 text-xs text-slate-400 font-medium">
                        ${new Date(doc.created_at).toLocaleDateString()}
                    </td>
                    <td class="px-8 py-6 text-right">
                        <div class="flex justify-end items-center space-x-1 opacity-0 group-hover:opacity-100 transition-opacity">
                            ${doc.status === 'completed' ? `
                                <button onclick="viewResult(${doc.id})" class="p-2.5 text-indigo-600 hover:bg-indigo-50 rounded-xl transition-all" title="View Results">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                </button>
                                <a href="/api/documents/${doc.id}/export" class="p-2.5 text-slate-400 hover:text-indigo-600 hover:bg-slate-50 rounded-xl transition-all" title="Download JSON">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                </a>
                            ` : ''}
                            
                            <button onclick="reprocess(${doc.id})" class="p-2.5 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded-xl transition-all" title="Redo Process">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                            </button>

                            <button onclick="deleteDocument(${doc.id})" class="p-2.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition-all" title="Delete Document">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        function getStatusClass(status) {
            switch (status) {
                case 'completed': return 'bg-emerald-50 text-emerald-600 border border-emerald-100';
                case 'processing': return 'bg-indigo-50 text-indigo-600 border border-indigo-100 anim-pulse';
                case 'failed': return 'bg-rose-50 text-rose-600 border border-rose-100';
                case 'uploaded': return 'bg-slate-100 text-slate-600 border border-slate-200';
                default: return 'bg-slate-50 text-slate-500';
            }
        }

        function addRuleRow() {
            const container = document.getElementById('rulesContainer');
            const row = document.createElement('div');
            row.className = 'rule-row flex items-center space-x-2';
            row.innerHTML = `
                <input type="text" placeholder="e.g. Always format dates as YYYY-MM-DD" class="flex-1 bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-xs focus:border-indigo-400 outline-none transition-all">
                <button type="button" onclick="removeRuleRow(this)" class="p-2 text-slate-300 hover:text-rose-500 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                </button>
            `;
            container.appendChild(row);
        }

        function removeRuleRow(btn) {
            btn.parentElement.remove();
        }

        uploadForm.onsubmit = async (e) => {
            e.preventDefault();
            if (fileInput.files.length === 0) return alert('Select a file first');

            const schema = document.getElementById('schemaInput').value;
            try {
                JSON.parse(schema);
            } catch (e) {
                return alert('Invalid JSON schema');
            }

            const ruleInputs = document.querySelectorAll('#rulesContainer input');
            const rules = Array.from(ruleInputs).map(i => i.value).filter(v => v.trim() !== '');

            const formData = new FormData();
            formData.append('file', fileInput.files[0]);
            formData.append('extraction_schema', schema);
            rules.forEach(rule => formData.append('extraction_rules[]', rule));

            uploadBtn.disabled = true;
            uploadBtn.innerHTML = '<span class="anim-pulse uppercase text-xs font-bold tracking-widest">Uploading...</span>';

            try {
                const response = await fetch('/api/documents', {
                    method: 'POST',
                    body: formData
                });
                
                if (response.ok) {
                    fileInput.value = '';
                    fileNameDisp.textContent = 'Select document';
                    // Reset rules
                    document.getElementById('rulesContainer').innerHTML = `
                        <div class="rule-row flex items-center space-x-2">
                            <input type="text" placeholder="e.g. Always format dates as YYYY-MM-DD" class="flex-1 bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-xs focus:border-indigo-400 outline-none transition-all">
                            <button type="button" onclick="removeRuleRow(this)" class="p-2 text-slate-300 hover:text-rose-500 transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            </button>
                        </div>
                    `;
                    fetchDocuments();
                } else {
                    const data = await response.json();
                    alert('Error: ' + JSON.stringify(data.errors || data.message));
                }
            } catch (error) {
                alert('Upload failed: ' + error.message);
            } finally {
                uploadBtn.disabled = false;
                uploadBtn.innerHTML = '<span>Process Document</span><svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>';
            }
        };

        async function viewResult(id) {
            try {
                const response = await fetch(`/api/documents/${id}`);
                const data = await response.json();
                
                if (data.extraction) {
                    const modal = document.getElementById('resultModal');
                    const content = document.getElementById('jsonContent');
                    const docName = document.getElementById('modalDocName');
                    const jsonStr = JSON.stringify(data.extraction.extracted_json, null, 4);
                    
                    docName.textContent = data.filename;
                    content.textContent = jsonStr;
                    modal.classList.remove('hidden');
                    document.body.style.overflow = 'hidden';

                    document.getElementById('downloadBtn').onclick = () => {
                        window.location.href = `/api/documents/${id}/export`;
                    };

                    document.getElementById('copyBtn').onclick = () => {
                        navigator.clipboard.writeText(jsonStr);
                        alert('JSON copied to clipboard');
                    };
                }
            } catch (error) {
                console.error('Error viewing result:', error);
            }
        }

        function closeModal() {
            document.getElementById('resultModal').classList.add('hidden');
            document.body.style.overflow = 'auto';
        }

        async function reprocess(id) {
            if(!confirm('Are you sure you want to redo the extraction for this document? Existing data will be cleared.')) return;
            try {
                await fetch(`/api/documents/${id}/process`, { method: 'POST' });
                fetchDocuments();
            } catch (error) {
                console.error('Error reprocessing:', error);
            }
        }

        async function deleteDocument(id) {
            if(!confirm('Permanently delete this document and all associated data?')) return;
            try {
                await fetch(`/api/documents/${id}`, { method: 'DELETE' });
                fetchDocuments();
            } catch (error) {
                console.error('Error deleting:', error);
            }
        }

        // Auto refresh
        setInterval(fetchDocuments, 3000);
        fetchDocuments();
    </script>
</body>
</html>
