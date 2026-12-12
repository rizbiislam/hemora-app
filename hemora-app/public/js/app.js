(() => {
    // 1. Mobile navigation toggle
    const navToggle = document.querySelector('[data-nav-toggle]');
    const navMenu = document.querySelector('[data-app-nav]');
    if (navToggle && navMenu) {
        navToggle.addEventListener('click', () => {
            const isOpen = navMenu.classList.toggle('is-open');
            navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    // 2. Live BMI Calculator (works on any container with [data-bmi-box])
    const initBmiBox = (box) => {
        const heightInput = box.querySelector('[data-bmi-height]');
        const weightInput = box.querySelector('[data-bmi-weight]');
        const valueEl = box.querySelector('[data-bmi-value]');
        const badgeEl = box.querySelector('[data-bmi-badge]');
        if (!heightInput || !weightInput || !valueEl || !badgeEl) return;

        const update = () => {
            const h = parseFloat(heightInput.value);
            const w = parseFloat(weightInput.value);
            if (!h || !w || h <= 0 || w <= 0) {
                valueEl.textContent = '—';
                badgeEl.textContent = 'Enter height & weight';
                badgeEl.className = 'status status-neutral';
                return;
            }
            const meters = h / 100;
            const bmi = Math.round((w / (meters * meters)) * 10) / 10;
            valueEl.textContent = bmi.toFixed(1);

            let label = 'Normal';
            let cls = 'status-success';
            if (bmi < 18.5) {
                label = 'Underweight';
                cls = 'status-warning';
            } else if (bmi >= 25 && bmi < 30) {
                label = 'Overweight';
                cls = 'status-warning';
            } else if (bmi >= 30) {
                label = 'Obese';
                cls = 'status-danger';
            }
            if (w < 45) {
                label += ' · Weight < 45 kg';
            }
            badgeEl.textContent = label;
            badgeEl.className = `status ${cls}`;
        };

        heightInput.addEventListener('input', update);
        weightInput.addEventListener('input', update);
        update();
    };

    document.querySelectorAll('[data-bmi-box]').forEach(initBmiBox);

    // 3. Dynamic User Edit Modal (Admin -> Users & Excel)
    const modal = document.querySelector('[data-user-modal]');
    if (modal) {
        const form = modal.querySelector('[data-user-modal-form]');
        const titleEl = modal.querySelector('[data-user-modal-title]');

        const setField = (name, val) => {
            const el = form.querySelector(`[name="${name}"]`);
            if (!el) return;
            if (el.type === 'checkbox') {
                el.checked = Boolean(val);
            } else {
                el.value = val ?? '';
            }
        };

        const openModal = (userData) => {
            form.action = userData.update_url;
            if (titleEl) titleEl.textContent = `Edit ${userData.name}`;
            setField('name', userData.name);
            setField('father_name', userData.father_name);
            setField('date_of_birth', userData.date_of_birth);
            setField('phone', userData.phone);
            setField('emergency_contact', userData.emergency_contact);
            setField('occupation', userData.occupation);
            setField('city', userData.city);
            setField('blood_group', userData.blood_group);
            setField('height_cm', userData.height_cm);
            setField('weight_kg', userData.weight_kg);
            setField('nid_no', userData.nid_no);
            setField('driving_license_no', userData.driving_license_no);
            setField('passport_no', userData.passport_no);
            setField('role', userData.role);
            setField('account_status', userData.account_status);
            setField('donor_opt_in', userData.donor_opt_in);

            // Trigger BMI recalculation inside modal
            const hInput = form.querySelector('[data-bmi-height]');
            if (hInput) hInput.dispatchEvent(new Event('input'));

            modal.classList.remove('is-hidden');
        };

        const closeModal = () => modal.classList.add('is-hidden');

        document.querySelectorAll('[data-edit-user]').forEach((btn) => {
            btn.addEventListener('click', () => {
                try {
                    const data = JSON.parse(btn.getAttribute('data-edit-user') || '{}');
                    openModal(data);
                } catch (_) {
                    // ignore malformed JSON
                }
            });
        });

        modal.querySelectorAll('[data-close-modal]').forEach((btn) => {
            btn.addEventListener('click', closeModal);
        });

        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });
    }

    // 4. Custom Report Builder (Dynamic dataset columns + select all/clear)
    const builder = document.querySelector('[data-report-builder]');
    if (builder) {
        const datasetSelect = builder.querySelector('[data-report-dataset]');
        const groups = builder.querySelectorAll('[data-columns-for]');
        const countEl = builder.querySelector('[data-column-count]');
        const selectAllBtn = builder.querySelector('[data-select-all-cols]');
        const clearAllBtn = builder.querySelector('[data-clear-all-cols]');

        const getActiveGroup = () => {
            const selected = datasetSelect.value;
            return builder.querySelector(`[data-columns-for="${selected}"]`);
        };

        const updateCount = () => {
            const active = getActiveGroup();
            if (!active || !countEl) return;
            const total = active.querySelectorAll('input[type="checkbox"]').length;
            const checked = active.querySelectorAll('input[type="checkbox"]:checked').length;
            countEl.textContent = `${checked} of ${total} columns selected`;
        };

        const syncDataset = () => {
            const selected = datasetSelect.value;
            groups.forEach((group) => {
                const isMatch = group.getAttribute('data-columns-for') === selected;
                group.classList.toggle('is-hidden', !isMatch);
                group.querySelectorAll('input[type="checkbox"]').forEach((cb) => {
                    cb.disabled = !isMatch;
                });
            });
            updateCount();
        };

        datasetSelect?.addEventListener('change', syncDataset);
        builder.addEventListener('change', (e) => {
            if (e.target.matches('input[type="checkbox"]')) updateCount();
        });

        selectAllBtn?.addEventListener('click', () => {
            getActiveGroup()?.querySelectorAll('input[type="checkbox"]').forEach((cb) => {
                cb.checked = true;
            });
            updateCount();
        });

        clearAllBtn?.addEventListener('click', () => {
            getActiveGroup()?.querySelectorAll('input[type="checkbox"]').forEach((cb) => {
                cb.checked = false;
            });
            updateCount();
        });

        syncDataset();
    }

    // 5. Print report button
    document.querySelectorAll('[data-print-report]').forEach((btn) => {
        btn.addEventListener('click', () => window.print());
    });

    // 6. Theme switcher (Light / Dark) + SuperAdmin brand accent
    const rootEl = document.documentElement;
    const savedTheme = localStorage.getItem('roktodesk_theme') || 'light';
    rootEl.setAttribute('data-theme', savedTheme);

    const customBrand = document.body?.getAttribute('data-brand-color');
    if (customBrand && /^#[0-9A-Fa-f]{6}$/.test(customBrand) && savedTheme !== 'dark') {
        rootEl.style.setProperty('--brand', customBrand);
    }

    const syncThemeButtons = (theme) => {
        document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
            btn.textContent = theme === 'dark' ? '☀ ' + (btn.getAttribute('data-light-label') || 'Light') : '🌙 ' + (btn.getAttribute('data-dark-label') || 'Dark');
        });
    };
    syncThemeButtons(savedTheme);

    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const next = rootEl.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            rootEl.setAttribute('data-theme', next);
            localStorage.setItem('roktodesk_theme', next);
            syncThemeButtons(next);
        });
    });

    // 7. Smart Optional Voice Assistant (Web Speech API + Text Fallback)
    const voiceFab = document.querySelector('[data-voice-fab]');
    const voicePanel = document.querySelector('[data-voice-panel]');
    if (voiceFab && voicePanel) {
        const closeBtn = voicePanel.querySelector('[data-voice-close]');
        const micBtn = voicePanel.querySelector('[data-voice-mic]');
        const statusEl = voicePanel.querySelector('[data-voice-status]');
        const cmdForm = voicePanel.querySelector('[data-voice-form]');
        const cmdInput = voicePanel.querySelector('[data-voice-input]');
        const isBn = document.documentElement.lang === 'bn';

        const speak = (text) => {
            if (statusEl) statusEl.textContent = text;
            if ('speechSynthesis' in window) {
                try {
                    window.speechSynthesis.cancel();
                    const utter = new SpeechSynthesisUtterance(text);
                    utter.lang = isBn ? 'bn-BD' : 'en-US';
                    window.speechSynthesis.speak(utter);
                } catch (_) {
                    // ignore speech synthesis errors
                }
            }
        };

        const runCommand = (raw) => {
            const q = (raw || '').trim().toLowerCase();
            if (!q) return;

            const navMap = [
                { keys: ['dashboard', 'overview', 'home', 'ড্যাশবোর্ড', 'হোম'], url: '/dashboard', label: isBn ? 'ড্যাশবোর্ডে যাচ্ছি' : 'Opening Dashboard' },
                { keys: ['request', 'blood request', 'অনুরোধ', 'রক্তের অনুরোধ'], url: '/requests', label: isBn ? 'রক্তের অনুরোধে যাচ্ছি' : 'Opening Blood Requests' },
                { keys: ['donor', 'দাতা', 'ডোনার'], url: '/donors', label: isBn ? 'দাতা তালিকায় যাচ্ছি' : 'Opening Donor Directory' },
                { keys: ['report', 'custom report', 'রিপোর্ট', 'এক্সেল'], url: '/custom-reports', label: isBn ? 'কাস্টম রিপোর্টে যাচ্ছি' : 'Opening Custom Reports' },
                { keys: ['profile', 'bmi', 'প্রোফাইল'], url: '/profile', label: isBn ? 'প্রোফাইলে যাচ্ছি' : 'Opening My Profile' },
                { keys: ['chat', 'message', 'চ্যাট'], url: '/chats', label: isBn ? 'চ্যাটে যাচ্ছি' : 'Opening Direct Chats' },
                { keys: ['safety', 'abuse', 'নিরাপত্তা'], url: '/reports', label: isBn ? 'নিরাপত্তা কেন্দ্রে যাচ্ছি' : 'Opening Safety Center' },
                { keys: ['setting', 'superadmin', 'সুপারঅ্যাডমিন', 'সেটিংস'], url: '/admin/settings', label: isBn ? 'সুপারঅ্যাডমিন সেটিংসে যাচ্ছি' : 'Opening SuperAdmin Settings' },
                { keys: ['user', 'ব্যবহারকারী'], url: '/admin/users', label: isBn ? 'ব্যবহারকারী তালিকায় যাচ্ছি' : 'Opening Users & Excel' },
                { keys: ['approval', 'অনুমোদন'], url: '/admin/approvals', label: isBn ? 'অনুমোদন তালিকায় যাচ্ছি' : 'Opening Approvals' },
                { keys: ['login', 'sign in', 'সাইন ইন'], url: '/login', label: isBn ? 'সাইন ইন পেজে যাচ্ছি' : 'Opening Sign In' },
                { keys: ['register', 'apply', 'আবেদন'], url: '/register', label: isBn ? 'নিবন্ধন পেজে যাচ্ছি' : 'Opening Registration' },
            ];

            if (q.includes('dark') || q.includes('ডার্ক')) {
                rootEl.setAttribute('data-theme', 'dark');
                localStorage.setItem('roktodesk_theme', 'dark');
                syncThemeButtons('dark');
                speak(isBn ? 'ডার্ক মোড চালু করা হয়েছে।' : 'Dark mode enabled.');
                return;
            }
            if (q.includes('light') || q.includes('লাইট')) {
                rootEl.setAttribute('data-theme', 'light');
                localStorage.setItem('roktodesk_theme', 'light');
                syncThemeButtons('light');
                speak(isBn ? 'লাইট মোড চালু করা হয়েছে।' : 'Light mode enabled.');
                return;
            }
            if (q.includes('bangla') || q.includes('bengali') || q.includes('বাংলা')) {
                speak('বাংলা ভাষা চালু হচ্ছে');
                window.location.href = '/locale/bn';
                return;
            }
            if (q.includes('english') || q.includes('ইংরেজি')) {
                speak('Switching to English');
                window.location.href = '/locale/en';
                return;
            }
            if (q.includes('availability') || q.includes('pool') || q.includes('প্রাপ্যতা')) {
                const kpi = document.querySelector('.kpi-card strong');
                if (kpi) {
                    speak(isBn ? `বর্তমানে প্রস্তুত রক্তদাতা সংখ্যা ${kpi.textContent}।` : `Current ready donor pool is ${kpi.textContent}.`);
                    return;
                }
            }

            for (const item of navMap) {
                if (item.keys.some((k) => q.includes(k))) {
                    speak(item.label);
                    setTimeout(() => { window.location.href = item.url; }, 450);
                    return;
                }
            }

            speak(isBn ? 'দুঃখিত, কমান্ডটি বুঝতে পারিনি। যেমন বলুন: দাতা, অনুরোধ, ডার্ক মোড, বা বাংলা।' : 'Command not recognized. Try: Donors, Requests, Reports, Dark mode, or Bangla.');
        };

        voiceFab.addEventListener('click', () => {
            voicePanel.classList.toggle('is-hidden');
        });
        closeBtn?.addEventListener('click', () => voicePanel.classList.add('is-hidden'));

        cmdForm?.addEventListener('submit', (e) => {
            e.preventDefault();
            runCommand(cmdInput?.value);
        });

        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (micBtn) {
            if (!SpeechRecognition) {
                micBtn.disabled = true;
                micBtn.title = 'Speech recognition not supported in this browser; type command below.';
            } else {
                const recognition = new SpeechRecognition();
                recognition.lang = isBn ? 'bn-BD' : 'en-US';
                recognition.interimResults = false;
                recognition.maxAlternatives = 1;

                micBtn.addEventListener('click', () => {
                    if (statusEl) statusEl.textContent = micBtn.getAttribute('data-listening-label') || 'Listening...';
                    try {
                        recognition.start();
                    } catch (_) {
                        // already started
                    }
                });

                recognition.addEventListener('result', (event) => {
                    const transcript = event.results?.[0]?.[0]?.transcript || '';
                    if (cmdInput) cmdInput.value = transcript;
                    runCommand(transcript);
                });

                recognition.addEventListener('error', () => {
                    if (statusEl) statusEl.textContent = isBn ? 'মাইক্রোফোন অ্যাক্সেস পাওয়া যায়নি। নিচে লিখে কমান্ড দিন।' : 'Mic unavailable. Type your command below.';
                });
            }
        }
    }
})();
