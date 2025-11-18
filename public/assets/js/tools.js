document.addEventListener('DOMContentLoaded', function () {
  const API = (typeof TOOLS_API_URL !== 'undefined') ? TOOLS_API_URL : 'src/pages/tools.php';
  const USER_ID = (typeof CURRENT_USER_ID !== 'undefined') ? Number(CURRENT_USER_ID) : 0;
  const ROLE = (typeof CURRENT_ROLE !== 'undefined') ? String(CURRENT_ROLE) : '';

  // --- Helpers ---
  const $ = (s, root = document) => root.querySelector(s);
  const $$ = (s, root = document) => Array.from(root.querySelectorAll(s));
  const show = (el) => {
    if (!el) return;
    el.classList.add('flex');
    el.classList.remove('hidden');
  };
  const hide = (el) => {
    if (!el) return;
    el.classList.remove('flex');
    el.classList.add('hidden');
  };
  const toJSON = async (res) => {
    const txt = await res.text();
    try { return JSON.parse(txt); } catch (e) { throw new Error(txt || res.statusText); }
  };
  const fetchJSON = (url, opts = {}) => fetch(url, opts).then(res => toJSON(res));

  // --- Modal close buttons (data-close attribute) ---
  $$('[data-close]').forEach(btn => {
    btn.addEventListener('click', (e) => {
      const id = btn.getAttribute('data-close');
      const m = document.getElementById(id);
      if (m) hide(m);
    });
  });

  window.refreshAllToolsData = function() {
    // Reset semua cache untuk memastikan data terbaru di-load
      companyCache = [];
      projectCache = [];
      techCache = [];
      
      // Force reload semua data
      if (typeof loadCompany === 'function') {
          loadCompany(true);
      }
      if (typeof loadProject === 'function') {
          loadProject(true);
      }
      if (typeof loadTechnicians === 'function') {
          loadTechnicians(true);
      }
  };

  // --- Tab switching ---
  const tabButtons = $$('[data-tab]');
  function activateTab(name) {
    // hide all
    ['company','project','personal'].forEach(t => {
      const sec = document.getElementById('tab-' + t);
      if (sec) sec.classList.add('hidden');
    });
    // toggle button styles
    tabButtons.forEach(b => b.classList.remove('bg-white','dark:bg-gray-900','border','border-b-0'));
    // show selected
    const btn = tabButtons.find(b => b.dataset.tab === name);
    if (btn) btn.classList.add('bg-white','dark:bg-gray-900','border','border-b-0');
    const secShow = document.getElementById('tab-' + name);
    if (secShow) secShow.classList.remove('hidden');

    // load content
    if (name === 'company') loadCompany(true);
    if (name === 'project') loadProject(true);
    if (name === 'personal') loadTechnicians(true);
  }

  tabButtons.forEach(b => b.addEventListener('click', () => activateTab(b.dataset.tab)));

  // default to company
  activateTab('company');

  // === Company Tab ===
  let companyCache = [];
  const tblCompany = $('#tblCompany');

  function renderCompany() {
      if (!tblCompany) return;
      const q = ($('#searchCompany')?.value || '').toLowerCase();
      tblCompany.innerHTML = '';
      
      companyCache
          .filter(t => (t.name || '').toLowerCase().includes(q) || (t.code || '').toLowerCase().includes(q))
          .forEach(t => {
              let statusHtml = '';
              const isHolder = Number(t.holder_id || 0) === USER_ID;
              
              // PERBAIKAN: Hanya tampilkan holder_name jika status bukan Ready
              const showHolderName = t.current_status !== 'Ready' && t.holder_name;
              
              if (t.current_status === 'Ready') {
                  // Ready: Administrator tidak bisa loan, technician bisa
                  if (ROLE !== 'administrator') {
                      statusHtml = `<button data-act="loan" data-id="${t.id}" class="px-2 py-1 bg-blue-600 text-white text-xs rounded">Loan</button>`;
                  }
              } 
              // Di function renderCompany() - perbaikan logic tombol handover
              else if (t.current_status === 'Loan' || t.current_status === 'Handover') {
                  if (isHolder) {
                      // PEMEGANG: Hanya bisa return
                      statusHtml = `<button data-act="return" data-id="${t.id}" class="px-2 py-1 bg-yellow-500 text-white text-xs rounded">Return</button>`;
                  } else if (ROLE === 'administrator') {
                      // ADMINISTRATOR: Bisa return paksa
                      statusHtml = `<button data-act="force_return" data-id="${t.id}" class="px-2 py-1 bg-red-600 text-white text-xs rounded">Return Paksa</button>`;
                  } else {
                      // BUKAN PEMEGANG: Bisa handover (meminta dari pemegang)
                      statusHtml = `<button data-act="handover" data-id="${t.id}" class="px-2 py-1 bg-indigo-500 text-white text-xs rounded">Handover</button>`;
                  }
              } 
              else if (t.current_status === 'Project') {
                  statusHtml = `<span class="inline-flex items-center px-2 py-1 rounded text-xs bg-purple-100 text-purple-800">Project</span>`;
              }

              // Indikator dot color
              const dotColor = t.current_status === 'Ready' ? 'bg-green-500'
                              : t.current_status === 'Loan' ? 'bg-yellow-500'
                              : t.current_status === 'Handover' ? 'bg-blue-500'
                              : t.current_status === 'Project' ? 'bg-purple-500'
                              : 'bg-gray-400';

              const tr = document.createElement('tr');
              tr.className = "hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer";
              tr.dataset.id = t.id;
              tr.innerHTML = `
                  <td class="px-4 py-2">${escapeHtml(t.name || '')}</td>
                  <td class="px-4 py-2">${escapeHtml(t.code || '')}</td>
                  <td class="px-4 py-2">${statusHtml}</td>
                  <td class="px-4 py-2">
                      <div class="inline-flex items-center">
                          <span class="w-3 h-3 rounded-full ${dotColor} mr-2"></span>
                          <span class="text-sm text-gray-700 dark:text-gray-200">${escapeHtml(t.current_status || '')}</span>
                          ${showHolderName ? `<span class="text-xs text-gray-500 ml-2">(${escapeHtml(t.holder_name)})</span>` : ''}
                      </div>
                  </td>
              `;

              // Click row untuk detail
              tr.addEventListener('click', (e) => {
                  if (e.target.closest('button')) return;
                  openToolDetail(t.id);
              });

              // Bind action buttons
              tr.querySelectorAll('button[data-act]').forEach(btn => {
                  btn.addEventListener('click', (ev) => {
                      ev.stopPropagation();
                      const act = btn.dataset.act;
                      const id = btn.dataset.id;
                      if (act === 'loan') {
                          document.getElementById("loanToolId").value = id;
                          show(document.getElementById("modalLoan"));
                      }
                      else if (act === 'handover') {
                          openHandoverModal(id);
                      }
                      else if (act === 'return') {
                          openReturnModal(id);
                      }
                      else if (act === 'force_return') {
                          if (confirm('Apakah Anda yakin ingin melakukan return paksa? Tool akan langsung dikembalikan ke PT. Artha Solusi Aditama.')) {
                              doForceReturn(id);
                          }
                      }
                  });
              });

              tblCompany.appendChild(tr);
          });
  }

  function loadCompany(force = false) {
    if (!force && companyCache.length) return renderCompany();
    fetchJSON(API + '?action=list_company_tools')
      .then(data => {
        companyCache = Array.isArray(data) ? data : [];
        renderCompany();
      })
      .catch(err => {
        console.error('loadCompany error', err);
        tblCompany.innerHTML = `<tr><td colspan="4" class="px-4 py-4 text-red-600">Gagal memuat data.</td></tr>`;
      });
  }

  // detail modal
  function openToolDetail(id) {
    fetchJSON(API + '?action=tool_detail&tool_id=' + encodeURIComponent(id))
      .then(d => {
        const body = $('#detailBody');
        const t = d.tool || {};
        const holder = d.holder;
        const history = d.history || [];
        body.innerHTML = `
          ${t.photo_path ? `<img src="${t.photo_path}" class="w-full h-56 object-contain rounded bg-gray-100 mb-3">` : ''}
          <div><b>Nama:</b> ${escapeHtml(t.name || '-')}</div>
          <div><b>Kode:</b> ${escapeHtml(t.code || '-')}</div>
          <div><b>Status:</b> ${escapeHtml(t.current_status || '-')}</div>
          ${holder ? `<div class="mt-2"><b>Dipinjam oleh:</b> ${escapeHtml(holder.full_name || '-')}</div>` : ''}
          <div class="mt-3">
          ${ROLE === 'administrator' ? `
          <div class="mt-4">
            <button data-act="delete" data-id="${t.id}" 
              class="px-3 py-1 bg-red-600 text-white rounded">Hapus Tool</button>
          </div>` : ''}
          </div>
        `;
        show($('#modalDetail'));
      })
      .catch(err => alert(String(err)));
  }

  // actions (loan/project/personal)
  function doLoanRequest(toolId) {
    if (!confirm('Kirim permintaan pinjam untuk tools ini?')) return;
    const fd = new FormData();
    fd.append('action', 'loan_request');
    fd.append('tool_id', toolId);
    fetch(API, { method: 'POST', body: fd }).then(res => toJSON(res)).then(j => {
      if (j.error) return alert(j.error);
      alert(j.message || 'Permintaan dikirim');
      loadCompany(true);
    }).catch(err => alert(String(err)));
  }

  function doHandover(toolId) {
    // placeholder flow: actual handover form -> teknisi B -> approve teknisi A
    alert('Flow Handover: form pemindahan ke teknisi lain harus dibuat (placeholder).');
  }

  function doReturn(toolId) {
    document.getElementById("returnToolId").value = toolId;
    show(document.getElementById("modalReturn"));
  }

  function doForceReturn(toolId) {
    const fd = new FormData();
    fd.append('action', 'force_return');
    fd.append('tool_id', toolId);
    
    fetch(API, { method: 'POST', body: fd })
        .then(res => toJSON(res))
        .then(j => {
            if (j.error) return alert(j.error);
            alert(j.message || 'Return paksa berhasil');
            loadCompany(true);
        })
        .catch(err => alert(String(err)));
  }

  // Add company tool form
  $('#btnAddCompanyTool')?.addEventListener('click', () => show($('#modalAddCompany')));
  $('#searchCompany')?.addEventListener('input', renderCompany);
  $('#formAddCompany')?.addEventListener('submit', function (ev) {
    ev.preventDefault();
    const fd = new FormData(this);
    fd.append('action', 'add_company_tool');
    fetch(API, { method: 'POST', body: fd }).then(res => toJSON(res)).then(j => {
      if (j.error) return alert(j.error);
      alert(j.message || 'Berhasil ditambahkan');
      hide($('#modalAddCompany'));
      this.reset();
      loadCompany(true);
    }).catch(err => alert(String(err)));
  });

  // === Project tab ===
  let projectCache = [];
  const tblProject = $('#tblProject');
  function renderProject() {
    if (!tblProject) return;
    const q = ($('#searchProject')?.value || '').toLowerCase();
    tblProject.innerHTML = '';
    projectCache
      .filter(t => (t.name||'').toLowerCase().includes(q) || (t.code||'').toLowerCase().includes(q))
      .forEach(t => {
        // if t.current_status !== 'Ready' disable checkbox
        const disabled = t.current_status !== 'Ready' ? 'disabled' : '';
        const checkedHtml = `<input type="checkbox" class="proj-chk" value="${t.id}" ${disabled}>`;
        const photoHtml = t.photo_path ? `<img src="${t.photo_path}" class="h-10 w-10 object-cover rounded">` : '-';
        const tr = document.createElement('tr');
        tr.className = 'hover:bg-gray-50 dark:hover:bg-gray-800';
        tr.innerHTML = `
          <td class="px-4 py-2">${checkedHtml}</td>
          <td class="px-4 py-2">${escapeHtml(t.name)}</td>
          <td class="px-4 py-2">${escapeHtml(t.code)}</td>
          <td class="px-4 py-2">${photoHtml}</td>
        `;
        tblProject.appendChild(tr);
      });
    updateProjectButtonState();
  }

  function loadProject(force = false) {
    if (!force && projectCache.length) return renderProject();
    fetchJSON(API + '?action=list_project_tools').then(data => {
      projectCache = Array.isArray(data) ? data : [];
      renderProject();
    }).catch(err => {
      tblProject.innerHTML = `<tr><td colspan="4" class="px-4 py-4 text-red-600">Gagal memuat data project.</td></tr>`;
    });
  }

  function updateProjectButtonState() {
    const any = $$('.proj-chk:checked').length > 0;
    const btn = $('#btnSubmitProject');
    if (btn) btn.disabled = !any;
  }

  // delegate checkbox change for project
  document.addEventListener('change', (e) => {
    if (e.target.classList.contains('proj-chk')) updateProjectButtonState();
  });

  $('#checkAllProject')?.addEventListener('change', function () {
    const on = this.checked;
    $$('.proj-chk').forEach(c => { if (!c.disabled) c.checked = on; });
    updateProjectButtonState();
  });

  $('#btnSubmitProject')?.addEventListener('click', function () {
    const ids = $$('.proj-chk:checked').map(i => i.value);
    if (!ids.length) return alert('Pilih minimal 1 tools');
    
    // Tampilkan modal project
    document.getElementById("projectToolIds").value = ids.join(',');
    show(document.getElementById("modalProject"));
  });

  // Camera options untuk mobile project form
  const projectCameraButtons = document.querySelectorAll('#modalProject .camera-btn');
  const projectPhotoInputDesktop = document.getElementById('proof_photo_desktop');

  if (projectCameraButtons) {
      projectCameraButtons.forEach(btn => {
          btn.addEventListener('click', function() {
              const source = this.dataset.source;
              
              // Buat elemen input file tersembunyi untuk mobile
              let mobileInput = document.getElementById('proof_photo_mobile');
              if (!mobileInput) {
                  mobileInput = document.createElement('input');
                  mobileInput.type = 'file';
                  mobileInput.id = 'proof_photo_mobile';
                  mobileInput.name = 'proof_photo';
                  mobileInput.accept = 'image/*';
                  mobileInput.style.display = 'none';
                  document.getElementById('formProject').appendChild(mobileInput);
                  
                  // Handle ketika file dipilih di mobile
                  mobileInput.addEventListener('change', function(e) {
                      if (projectPhotoInputDesktop && this.files.length > 0) {
                          // Transfer file ke input desktop untuk konsistensi
                          const dataTransfer = new DataTransfer();
                          dataTransfer.items.add(this.files[0]);
                          projectPhotoInputDesktop.files = dataTransfer.files;
                      }
                      previewProjectPhoto(this.files[0]);
                  });
              }
              
              // Atur atribut berdasarkan sumber
              if (source === 'camera') {
                  mobileInput.setAttribute('capture', 'environment');
              } else {
                  mobileInput.removeAttribute('capture');
              }
              
              // Trigger click pada input file mobile
              mobileInput.click();
          });
      });
  }

  // Photo preview function untuk project
  function previewProjectPhoto(file) {
      const projectPhotoPreview = document.getElementById('projectPhotoPreview');
      if (file && projectPhotoPreview) {
          const img = projectPhotoPreview.querySelector('img');
          img.src = URL.createObjectURL(file);
          projectPhotoPreview.classList.remove('hidden');
      }
  }

  // Handle desktop file input change untuk project
  if (projectPhotoInputDesktop) {
      projectPhotoInputDesktop.addEventListener('change', function(e) {
          previewProjectPhoto(this.files[0]);
      });
  }

  // Form project submission
  const formProject = document.getElementById('formProject');
  if (formProject) {
      formProject.addEventListener('submit', function(ev) {
          ev.preventDefault();
          const fd = new FormData(this);
          const toolIds = this.querySelector('input[name="tool_ids"]').value.split(',');
          
          fd.append('action', 'project_request');
          toolIds.forEach(id => {
              if (id) fd.append('tool_ids[]', id);
          });
          
          // Validasi tanggal
          const startDate = new Date(fd.get('start_date'));
          const endDate = new Date(fd.get('end_date'));
          if (startDate > endDate) {
              return alert('Tanggal selesai harus setelah tanggal mulai');
          }

          fetch(API, { method: 'POST', body: fd })
              .then(res => toJSON(res))
              .then(j => {
                  if (j.error) return alert(j.error);
                  alert(j.message || 'Pengajuan project dikirim');
                  hide(document.getElementById('modalProject'));
                  this.reset();
                  
                  // Reset preview
                  const projectPhotoPreview = document.getElementById('projectPhotoPreview');
                  if (projectPhotoPreview) projectPhotoPreview.classList.add('hidden');
                  
                  // Refresh data
                  loadProject(true);
                  loadCompany(true);
              })
              .catch(err => alert(String(err)));
      });
  }
  $('#searchProject')?.addEventListener('input', renderProject);

  // === Personal tab ===
  let techCache = [];
  function renderTechnicians() {
    const q = ($('#searchTechnician')?.value || '').toLowerCase();
    const grid = $('#gridTechnicians');
    if (!grid) return;
    grid.innerHTML = '';
    techCache.filter(t => (t.full_name||'').toLowerCase().includes(q)).forEach(t => {
      const card = document.createElement('div');
      card.className = 'p-4 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 flex items-center gap-3 hover:shadow cursor-pointer';
      const avatar = t.avatar || './public/assets/images/avatar-default.png';
      card.innerHTML = `<img src="${avatar}" class="h-12 w-12 rounded-full object-cover bg-gray-200"><div><div class="font-medium">${escapeHtml(t.full_name)}</div><div class="text-xs text-gray-500">Teknisi</div></div>`;
      card.addEventListener('click', () => openTechTools(t));
      grid.appendChild(card);
    });

    // fill assign select
    const sel = $('#assignToSelect');
    if (sel) {
      sel.innerHTML = `<option value="">-- pilih teknisi --</option>`;
      techCache.forEach(t => {
        const opt = document.createElement('option');
        opt.value = t.id; opt.textContent = t.full_name;
        sel.appendChild(opt);
      });
    }
  }

  function loadTechnicians(force = false) {
    if (!force && techCache.length) return renderTechnicians();
    fetchJSON(API + '?action=list_technicians').then(data => {
      techCache = Array.isArray(data) ? data : [];
      renderTechnicians();
    }).catch(err => {
      $('#gridTechnicians').innerHTML = `<div class="text-red-600">Gagal memuat teknisi.</div>`;
    });
  }

  $('#searchTechnician')?.addEventListener('input', renderTechnicians);

  function openTechTools(user) {
    $('#techToolsTitle').textContent = 'Tools • ' + (user.full_name || '');
    fetchJSON(API + '?action=list_personal_tools&technician_id=' + encodeURIComponent(user.id)).then(list => {
      const tb = $('#tblTechTools');
      tb.innerHTML = '';
      (list || []).forEach(t => {
        const tr = document.createElement('tr');
        tr.className = 'hover:bg-gray-50 dark:hover:bg-gray-800';
        const indicatorColor = t.current_status === 'Good' ? 'bg-green-500' : (t.current_status === 'Repair' ? 'bg-yellow-500' : (t.current_status === 'Missing' ? 'bg-red-600 animate-pulse' : 'bg-gray-400'));
        tr.innerHTML = `<td class="px-4 py-2">${escapeHtml(t.name)}</td>
                        <td class="px-4 py-2">${escapeHtml(t.code)}</td>
                        <td class="px-4 py-2">${escapeHtml(t.condition_notes || '-')}</td>
                        <td class="px-4 py-2"><span class="inline-block w-3 h-3 rounded-full ${indicatorColor} mr-2"></span>${escapeHtml(t.current_status || '')}</td>`;
        tb.appendChild(tr);
      });
      show($('#modalTechTools'));
    }).catch(err => alert(String(err)));
  }

  $('#btnAddPersonalTool')?.addEventListener('click', () => {
    loadTechnicians(true);
    show($('#modalAddPersonal'));
  });

  $('#formAddPersonal')?.addEventListener('submit', function (ev) {
    ev.preventDefault();
    const fd = new FormData(this);
    fd.append('action', 'add_personal_tool');
    fetch(API, { method: 'POST', body: fd }).then(res => toJSON(res)).then(j => {
      if (j.error) return alert(j.error);
      alert(j.message || 'Personal tool ditambahkan');
      hide($('#modalAddPersonal'));
      this.reset();
      loadTechnicians(true);
    }).catch(err => alert(String(err)));
  });

  // init loads
  loadCompany(true);
  loadProject(true);
  loadTechnicians(true);

  // small helpers
  function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }
  function $trim(s) { return (s||'').toString().trim(); }

  // Loan form submit
  $('#formLoan')?.addEventListener('submit', function (ev) {
      ev.preventDefault();
      const fd = new FormData(this);
      fd.append('action', 'loan_request');

      fetch(API, { method: 'POST', body: fd })
          .then(res => toJSON(res))
          .then(j => {
              if (j.error) return alert(j.error);
              alert(j.message || 'Permintaan berhasil dikirim');
              hide($('#modalLoan'));
              this.reset();
              loadCompany(true); // Refresh data
          })
          .catch(err => alert(String(err)));
  });

    // Return functionality
    function openReturnModal(toolId) {
    document.getElementById("returnToolId").value = toolId;
    show(document.getElementById("modalReturn"));
    }

    // ===== RETURN FUNCTIONALITY =====
    function openReturnModal(toolId) {
        document.getElementById("returnToolId").value = toolId;
        show(document.getElementById("modalReturn"));
    }

    // Camera options for mobile return form
    const cameraButtons = document.querySelectorAll('.camera-btn');
    const returnPhotoInputDesktop = document.getElementById('return_photo_desktop');

    if (cameraButtons) {
        cameraButtons.forEach(btn => {
            btn.addEventListener('click', function() {
                const source = this.dataset.source;
                
                // Buat elemen input file tersembunyi untuk mobile
                let mobileInput = document.getElementById('return_photo_mobile');
                if (!mobileInput) {
                    mobileInput = document.createElement('input');
                    mobileInput.type = 'file';
                    mobileInput.id = 'return_photo_mobile';
                    mobileInput.name = 'return_photo';
                    mobileInput.accept = 'image/*';
                    mobileInput.style.display = 'none';
                    document.getElementById('formReturn').appendChild(mobileInput);
                    
                    // Handle ketika file dipilih di mobile
                    mobileInput.addEventListener('change', function(e) {
                        if (returnPhotoInputDesktop && this.files.length > 0) {
                            // Transfer file ke input desktop untuk konsistensi
                            const dataTransfer = new DataTransfer();
                            dataTransfer.items.add(this.files[0]);
                            returnPhotoInputDesktop.files = dataTransfer.files;
                        }
                        previewPhoto(this.files[0]);
                    });
                }
                
                // Atur atribut berdasarkan sumber
                if (source === 'camera') {
                    mobileInput.setAttribute('capture', 'environment');
                } else {
                    mobileInput.removeAttribute('capture');
                }
                
                // Trigger click pada input file mobile
                mobileInput.click();
            });
        });
    }

    // Photo preview function
    function previewPhoto(file) {
        const returnPhotoPreview = document.getElementById('returnPhotoPreview');
        if (file && returnPhotoPreview) {
            const img = returnPhotoPreview.querySelector('img');
            img.src = URL.createObjectURL(file);
            returnPhotoPreview.classList.remove('hidden');
        }
    }

    // Handle desktop file input change
    if (returnPhotoInputDesktop) {
        returnPhotoInputDesktop.addEventListener('change', function(e) {
            previewPhoto(this.files[0]);
        });
    }

    // Form return submission
    const formReturn = document.getElementById('formReturn');
    if (formReturn) {
        formReturn.addEventListener('submit', function(ev) {
            ev.preventDefault();
            const fd = new FormData(this);
            fd.append('action', 'return_request');

            fetch(API, { method: 'POST', body: fd })
                .then(res => toJSON(res))
                .then(j => {
                    if (j.error) return alert(j.error);
                    alert(j.message || 'Pengajuan pengembalian dikirim');
                    hide(document.getElementById('modalReturn'));
                    this.reset();
                    
                    // Reset preview
                    const returnPhotoPreview = document.getElementById('returnPhotoPreview');
                    if (returnPhotoPreview) returnPhotoPreview.classList.add('hidden');
                    
                    // Refresh data
                    loadCompany(true);
                })
                .catch(err => alert(String(err)));
        });
    }

    // Update event handler untuk tombol return
    document.addEventListener('click', function(e) {
        if (e.target && e.target.hasAttribute('data-act') && e.target.getAttribute('data-act') === 'return') {
            const toolId = e.target.getAttribute('data-id');
            openReturnModal(toolId);
        }
    });

  function openHandoverModal(toolId) {
    document.getElementById("handoverToolId").value = toolId;
    
    // Ambil info tool terlebih dahulu untuk mengetahui pemegang saat ini
    fetchJSON(API + '?action=tool_detail&tool_id=' + encodeURIComponent(toolId))
        .then(data => {
            const tool = data.tool || {};
            const holder = data.holder || {};
            
            // Tampilkan info siapa pemegang saat ini
            const modal = document.getElementById("modalHandover");
            
            // Hapus info sebelumnya jika ada
            const existingInfo = modal.querySelector('.handover-info');
            if (existingInfo) {
                existingInfo.remove();
            }
            
            const infoElement = document.createElement('div');
            infoElement.className = 'handover-info bg-blue-50 p-3 rounded mb-3 text-sm';
            infoElement.innerHTML = `Anda akan meminjam tools ini dari: <strong>${escapeHtml(holder.full_name || 'Pemegang tidak diketahui')}</strong>`;
            
            // Sisipkan info di atas form (pastikan form ada di modal)
            const form = modal.querySelector('form');
            if (form && form.parentNode) {
                form.parentNode.insertBefore(infoElement, form);
            } else {
                // Fallback: tambahkan ke modal langsung
                modal.appendChild(infoElement);
            }
            
            // Load daftar teknisi
            return fetchJSON(API + '?action=list_technicians');
        })
        .then(techs => {
            const select = document.getElementById("handoverToUser");
            select.innerHTML = '<option value="">-- Pilih Teknisi Lain --</option>';
            
            // Untuk handover, to_user_id harus selalu user yang sedang login (yang meminta handover)
            // Jadi kita set otomatis dan sembunyikan select
            select.style.display = 'none';
            
            // Buat hidden input untuk to_user_id
            let hiddenInput = document.getElementById("handoverToUserHidden");
            if (!hiddenInput) {
                hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.id = "handoverToUserHidden";
                hiddenInput.name = "to_user_id";
                document.getElementById("formHandover").appendChild(hiddenInput);
            }
            hiddenInput.value = USER_ID;
            
            show(document.getElementById("modalHandover"));
        })
        .catch(err => {
            console.error('Handover error:', err);
            alert('Gagal memuat informasi handover: ' + err.message);
        });
}

  // Handover form submit
  $('#formHandover')?.addEventListener('submit', function (ev) {
      ev.preventDefault();
      const fd = new FormData(this);
      fd.append('action', 'handover_request');
      
      fetch(API, { method: 'POST', body: fd })
          .then(res => toJSON(res))
          .then(j => {
              if (j.error) return alert(j.error);
              alert(j.message || 'Permintaan handover dikirim');
              hide($('#modalHandover'));
              this.reset();
              loadCompany(true); // Refresh data
          })
          .catch(err => alert(String(err)));
  });

  // Di function openToolDetail() - tambahkan event handler untuk delete
function openToolDetail(id) {
    fetchJSON(API + '?action=tool_detail&tool_id=' + encodeURIComponent(id))
      .then(d => {
        const body = $('#detailBody');
        const t = d.tool || {};
        const holder = d.holder;
        const history = d.history || [];
        body.innerHTML = `
          ${t.photo_path ? `<img src="${t.photo_path}" class="w-full h-56 object-contain rounded bg-gray-100 mb-3">` : ''}
          <div><b>Nama:</b> ${escapeHtml(t.name || '-')}</div>
          <div><b>Kode:</b> ${escapeHtml(t.code || '-')}</div>
          <div><b>Status:</b> ${escapeHtml(t.current_status || '-')}</div>
          ${holder ? `<div class="mt-2"><b>Dipinjam oleh:</b> ${escapeHtml(holder.full_name || '-')}</div>` : ''}
          <div class="mt-3">
          ${ROLE === 'administrator' ? `
          <div class="mt-4">
            <button data-act="delete" data-id="${t.id}" 
              class="px-3 py-1 bg-red-600 text-white rounded">Hapus Tool</button>
          </div>` : ''}
          </div>
        `;
        
        // TAMBAHKAN: Event handler untuk tombol delete
        const deleteBtn = body.querySelector('button[data-act="delete"]');
        if (deleteBtn) {
            deleteBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                const toolId = this.dataset.id;
                if (confirm('Apakah Anda yakin ingin menghapus tool ini? Tindakan ini tidak dapat dibatalkan.')) {
                    deleteTool(toolId);
                }
            });
        }
        
        show($('#modalDetail'));
      })
      .catch(err => alert(String(err)));
}

// TAMBAHKAN: Function untuk delete tool
function deleteTool(toolId) {
    const fd = new FormData();
    fd.append('action', 'delete_company_tool');
    fd.append('tool_id', toolId);
    
    fetch(API, { method: 'POST', body: fd })
        .then(res => toJSON(res))
        .then(j => {
            if (j.error) return alert(j.error);
            alert(j.message || 'Tool berhasil dihapus');
            hide($('#modalDetail'));
            loadCompany(true);
        })
        .catch(err => alert(String(err)));
}
  
});