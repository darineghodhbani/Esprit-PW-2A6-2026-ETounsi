/*
 * Contrôle de saisie commun à tout le site (même rendu que la page de connexion).
 * - Le navigateur n'affiche plus ses bulles : chaque formulaire passe en novalidate
 *   et les erreurs s'écrivent en rouge sous le champ.
 * - Règles précises : attribut data-validate="required|email|min:3…".
 * - Les attributs HTML (required, pattern, min, max, minlength, maxlength, type,
 *   accept) sont lus aussi : ils donnent le même message rouge.
 * - Les formulaires de la Municipalité (data-municipalite-validation) gardent leur
 *   propre contrôle ; data-no-validate désactive le contrôle d'un formulaire.
 */
(function () {
    'use strict';
    if (window.__etControleSaisie) return;
    window.__etControleSaisie = true;

    var THEME = 'front';
    var AR = (document.documentElement.getAttribute('lang') || '').slice(0, 2) === 'ar';
    function m(fr, ar) { return AR ? ar : fr; }

    function aujourdhui() {
        var d = new Date();
        d.setHours(0, 0, 0, 0);
        return d;
    }
    function lireDate(v) {
        var p = /^(\d{4})-(\d{2})-(\d{2})$/.exec(v.trim());
        if (!p) return null;
        var d = new Date(+p[1], +p[2] - 1, +p[3]);
        return d.getFullYear() === +p[1] && d.getMonth() === +p[2] - 1 && d.getDate() === +p[3] ? d : null;
    }
    function afficherDate(v) {
        var d = lireDate(v);
        return d ? d.toLocaleDateString(AR ? 'ar-TN' : 'fr-FR') : v;
    }

    var rules = {
        required: function (v) {
            return v.trim() !== '' ? null : m('Ce champ est obligatoire.', 'هذه الخانة إجبارية.');
        },
        name: function (v) {
            return /^[A-Za-zÀ-ÖØ-öø-ÿ][A-Za-zÀ-ÖØ-öø-ÿ '\-]{1,49}$/.test(v.trim()) ? null : m('Utilisez 2 à 50 lettres.', 'استعمل من 2 إلى 50 حرفًا.');
        },
        lettres: function (v) {
            return /^[A-Za-zÀ-ÖØ-öø-ÿ؀-ۿ][A-Za-zÀ-ÖØ-öø-ÿ؀-ۿ '’\-]*$/.test(v.trim()) ? null : m('Utilisez seulement des lettres.', 'استعمل الحروف فقط.');
        },
        email: function (v) {
            return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()) ? null : m("L'email n'est pas valide.", 'البريد الإلكتروني غير صالح.');
        },
        phone: function (v) {
            var ok = THEME === 'back' ? /^[2-9][0-9]{7}$/ : /^[0-9]{8}$/;
            return ok.test(v.trim()) ? null : m('Le téléphone doit contenir 8 chiffres (ex : 22123456).', 'رقم الهاتف يتكون من 8 أرقام (مثال: 22123456).');
        },
        telephone: function (v) {
            return /^\+?[0-9][0-9 ()-]{6,24}$/.test(v.trim()) ? null : m('Saisissez un numéro de téléphone valide (ex : 22123456).', 'أدخل رقم هاتف صالحًا (مثال: 22123456).');
        },
        cin: function (v) {
            return /^[0-9]{8}$/.test(v.trim()) ? null : m('Le numéro CIN doit contenir exactement 8 chiffres.', 'رقم بطاقة التعريف يتكون من 8 أرقام بالضبط.');
        },
        password: function (v) {
            return (v.length >= 8 && /[A-Z]/.test(v) && /[a-z]/.test(v) && /[0-9]/.test(v))
                ? null : m('Au moins 8 caractères, dont une majuscule, une minuscule et un chiffre.', '8 أحرف على الأقل، منها حرف كبير وحرف صغير ورقم.');
        },
        match: function (v, otherId) {
            var other = document.getElementById(otherId);
            return other && other.value === v ? null : m('Les deux valeurs ne sont pas identiques.', 'القيمتان غير متطابقتين.');
        },
        min: function (v, n) {
            return v.trim().length >= parseInt(n, 10) ? null : m('Au moins ' + n + ' caractères.', n + ' أحرف على الأقل.');
        },
        max: function (v, n) {
            return v.trim().length <= parseInt(n, 10) ? null : m('Au maximum ' + n + ' caractères.', n + ' حرفًا على الأكثر.');
        },
        text: function (v) {
            return isNaN(v.trim()) ? null : m('Ce champ doit être un texte, pas un nombre.', 'يجب أن تكون هذه الخانة نصًا وليس رقمًا.');
        },
        sansBalises: function (v) {
            return /[<>]/.test(v) ? m('Les caractères < et > ne sont pas acceptés.', 'الرمزان < و > غير مقبولين.') : null;
        },
        number: function (v) {
            return /^[0-9]+$/.test(v.trim()) ? null : m('Entrez un nombre entier positif.', 'أدخل عددًا صحيحًا موجبًا.');
        },
        positive: function (v) {
            return parseInt(v, 10) > 0 ? null : m('Le nombre doit être supérieur à 0.', 'يجب أن يكون العدد أكبر من 0.');
        },
        montant: function (v) {
            var t = v.trim();
            if (!/^\d{1,9}([.,]\d{1,3})?$/.test(t)) return m('Saisissez un montant en dinars, avec 3 décimales au maximum (ex : 45,500).', 'أدخل مبلغًا بالدينار، بثلاثة أرقام بعد الفاصل على الأكثر (مثال: 45,500).');
            return parseFloat(t.replace(',', '.')) > 0 ? null : m('Le montant doit être supérieur à zéro.', 'يجب أن يكون المبلغ أكبر من صفر.');
        },
        montantZero: function (v) {
            return /^\d{1,9}([.,]\d{1,3})?$/.test(v.trim()) ? null : m('Saisissez un montant en dinars, avec 3 décimales au maximum (ex : 45,500).', 'أدخل مبلغًا بالدينار، بثلاثة أرقام بعد الفاصل على الأكثر (مثال: 45,500).');
        },
        year: function (v) {
            var annee = parseInt(v, 10);
            return annee >= 2000 && annee <= 2100 ? null : m("L'année doit être comprise entre 2000 et 2100.", 'يجب أن تكون السنة بين 2000 و2100.');
        },
        date: function (v) {
            return lireDate(v) || !isNaN(Date.parse(v)) ? null : m("La date n'est pas valide.", 'التاريخ غير صالح.');
        },
        pastDate: function (v) {
            var d = lireDate(v);
            if (!d) return m("La date n'est pas valide.", 'التاريخ غير صالح.');
            return d <= aujourdhui() ? null : m('La date ne peut pas être dans le futur.', 'لا يمكن أن يكون التاريخ في المستقبل.');
        },
        futureDate: function (v) {
            var d = lireDate(v) || new Date(v);
            if (isNaN(d)) return m("La date n'est pas valide.", 'التاريخ غير صالح.');
            d.setHours(0, 0, 0, 0);
            return d >= aujourdhui() ? null : m("La date doit être aujourd'hui ou plus tard.", 'يجب أن يكون التاريخ اليوم أو بعده.');
        },
        apres: function (v, autreId) {
            var autre = document.getElementById(autreId);
            var d = lireDate(v), debut = autre && lireDate(autre.value);
            if (!d || !debut) return null;
            return d >= debut ? null : m('Cette date doit être le ' + afficherDate(autre.value) + ' ou après.', 'يجب أن يكون هذا التاريخ ' + afficherDate(autre.value) + ' أو بعده.');
        },
        suivi: function (v) {
            return /^ET[0-9A-Z]{6,20}TN$/i.test(v.trim()) ? null : m('Le numéro de suivi commence par ET et finit par TN (ex : ET000001TN).', 'رقم التتبع يبدأ بـ ET وينتهي بـ TN (مثال: ET000001TN).');
        },
        apresNaissance: function (v, selectId) {
            var select = document.getElementById(selectId);
            var option = select && select.options[select.selectedIndex];
            var naissance = option && option.getAttribute('data-naissance');
            var d = lireDate(v);
            if (!d || !naissance || !lireDate(naissance)) return null;
            return d >= lireDate(naissance) ? null : m('Les soins ne peuvent pas précéder la naissance du bénéficiaire (' + afficherDate(naissance) + ').', 'لا يمكن أن يسبق العلاج تاريخ ولادة المستفيد (' + afficherDate(naissance) + ').');
        },
        naissance: function (v) {
            var d = lireDate(v);
            if (!d) return m("La date n'est pas valide.", 'التاريخ غير صالح.');
            if (d > aujourdhui()) return m('La date de naissance ne peut pas être dans le futur.', 'لا يمكن أن يكون تاريخ الولادة في المستقبل.');
            return d.getFullYear() >= 1900 ? null : m('Vérifiez l’année de naissance.', 'تثبّت من سنة الولادة.');
        },
        matricule: function (v) {
            return /^[a-zA-Z0-9][a-zA-Z0-9\/ -]{1,31}$/.test(v.trim()) ? null : m('Le matricule contient 2 à 32 caractères : lettres, chiffres, espace, - ou /.', 'المعرف يتكون من 2 إلى 32 رمزًا: حروف وأرقام ومسافة و- أو /.');
        },
        reference: function (v) {
            return /^[A-Za-z0-9][A-Za-z0-9\/ ._-]{2,99}$/.test(v.trim()) ? null : m('La référence contient 3 à 100 caractères : lettres, chiffres, espace, . - _ ou /.', 'المرجع يتكون من 3 إلى 100 رمز: حروف وأرقام ومسافة و. - _ أو /.');
        },
        recu: function (v) {
            return /^[A-Za-z0-9][A-Za-z0-9\/-]{3,29}$/.test(v.trim()) ? null : m('La référence du reçu contient 4 à 30 caractères : lettres, chiffres, - ou /.', 'مرجع الوصل يتكون من 4 إلى 30 رمزًا: حروف وأرقام و- أو /.');
        },
        codePostal: function (v) {
            return /^[0-9]{4}$/.test(v.trim()) ? null : m('Le code postal contient 4 chiffres.', 'الرمز البريدي يتكون من 4 أرقام.');
        },
        latitude: function (v) {
            var t = v.trim().replace(',', '.');
            var n = parseFloat(t);
            return /^-?\d{1,3}(\.\d{1,6})?$/.test(t) && n >= 30 && n <= 38 ? null : m('La latitude doit être un nombre entre 30 et 38 (Tunisie).', 'يجب أن يكون خط العرض بين 30 و38 (تونس).');
        },
        longitude: function (v) {
            var t = v.trim().replace(',', '.');
            var n = parseFloat(t);
            return /^-?\d{1,3}(\.\d{1,6})?$/.test(t) && n >= 7 && n <= 12 ? null : m('La longitude doit être un nombre entre 7 et 12 (Tunisie).', 'يجب أن يكون خط الطول بين 7 و12 (تونس).');
        },
        carte: function (v) {
            return /^[0-9]{16}$/.test(v.trim()) ? null : m('Le numéro de carte doit contenir 16 chiffres.', 'رقم البطاقة يتكون من 16 رقمًا.');
        },
        code: function (v) {
            return /^[0-9]{3}$/.test(v.trim()) ? null : m('Le code doit contenir 3 chiffres.', 'الرمز يتكون من 3 أرقام.');
        }
    };

    function estControlable(field) {
        if (!field.name && !field.id) return false;
        if (field.disabled || field.readOnly && field.type !== 'file') return false;
        var type = (field.type || '').toLowerCase();
        if (['hidden', 'submit', 'button', 'reset', 'image'].indexOf(type) !== -1) return false;
        if (field.closest('[hidden], .d-none')) return false;
        return field.hasAttribute('data-validate') || field.willValidate;
    }

    function messageNatif(field) {
        var v = field.validity;
        var type = (field.type || '').toLowerCase();
        if (!v || v.valid) return null;
        if (v.valueMissing) {
            if (field.tagName === 'SELECT') return m('Choisissez une option dans la liste.', 'اختر خيارًا من القائمة.');
            if (type === 'checkbox') return m('Cochez cette case pour continuer.', 'أشّر على هذه الخانة للمواصلة.');
            if (type === 'radio') return m('Choisissez une option.', 'اختر خيارًا.');
            if (type === 'file') return m('Ajoutez un fichier.', 'أضف ملفًا.');
            return rules.required('');
        }
        if (v.badInput) {
            if (type === 'number') return m('Entrez un nombre.', 'أدخل عددًا.');
            return m("La date n'est pas valide.", 'التاريخ غير صالح.');
        }
        if (v.typeMismatch) {
            if (type === 'email') return rules.email('');
            if (type === 'url') return m("L'adresse web n'est pas valide.", 'عنوان الموقع غير صالح.');
            return m("Le format n'est pas valide.", 'الصيغة غير صالحة.');
        }
        if (v.patternMismatch) return field.getAttribute('data-message') || field.title || m("Le format de ce champ n'est pas valide.", 'صيغة هذه الخانة غير صالحة.');
        if (v.tooShort) return rules.min('', field.minLength);
        if (v.tooLong) return m('Au maximum ' + field.maxLength + ' caractères.', field.maxLength + ' حرفًا على الأكثر.');
        if (v.rangeUnderflow) {
            if (type === 'date') return m('La date doit être le ' + afficherDate(field.min) + ' ou après.', 'يجب أن يكون التاريخ ' + afficherDate(field.min) + ' أو بعده.');
            return m('La valeur doit être au moins ' + field.min + '.', 'يجب أن تكون القيمة ' + field.min + ' على الأقل.');
        }
        if (v.rangeOverflow) {
            if (type === 'date') return m('La date doit être le ' + afficherDate(field.max) + ' ou avant.', 'يجب أن يكون التاريخ ' + afficherDate(field.max) + ' أو قبله.');
            return m('La valeur doit être au plus ' + field.max + '.', 'يجب أن تكون القيمة ' + field.max + ' على الأكثر.');
        }
        if (v.stepMismatch) {
            var pas = field.getAttribute('step') || '1';
            if (pas === '1') return m('Entrez un nombre entier.', 'أدخل عددًا صحيحًا.');
            var dec = (pas.split('.')[1] || '').length;
            return m('Utilisez au maximum ' + dec + ' chiffre(s) après la virgule.', 'استعمل ' + dec + ' أرقام على الأكثر بعد الفاصل.');
        }
        return field.validationMessage || m("La valeur n'est pas valide.", 'القيمة غير صالحة.');
    }

    function controleFichiers(field) {
        if ((field.type || '').toLowerCase() !== 'file' || !field.files || !field.files.length) return null;
        var max = parseInt(field.getAttribute('data-max-files') || '0', 10);
        if (max && field.files.length > max) return m('Ajoutez au maximum ' + max + ' fichier(s).', 'أضف ' + max + ' ملفات على الأكثر.');
        var taille = parseFloat(field.getAttribute('data-max-size') || '0');
        var totalMax = parseFloat(field.getAttribute('data-max-total') || '0');
        var total = 0;
        for (var t = 0; t < field.files.length; t++) total += field.files[t].size;
        if (totalMax && total > totalMax * 1024 * 1024) return m('Les fichiers dépassent ' + totalMax + ' Mo au total.', 'تتجاوز الملفات ' + totalMax + ' ميغابايت في المجموع.');
        var accept = (field.getAttribute('accept') || '').toLowerCase().split(',').map(function (s) { return s.trim(); }).filter(Boolean);
        for (var i = 0; i < field.files.length; i++) {
            var f = field.files[i];
            var nom = f.name.toLowerCase();
            if (accept.length && !accept.some(function (a) {
                if (a.charAt(0) === '.') return nom.slice(-a.length) === a;
                if (a.slice(-2) === '/*') return (f.type || '').indexOf(a.slice(0, -1)) === 0;
                return (f.type || '') === a;
            })) {
                var formats = accept.filter(function (a) { return a.charAt(0) === '.'; });
                var liste = (formats.length ? formats : accept).join(', ');
                return m('Le fichier « ' + f.name + ' » n’a pas un format accepté (' + liste + ').', 'صيغة الملف « ' + f.name + ' » غير مقبولة (' + liste + ').');
            }
            if (taille && f.size > taille * 1024 * 1024) return m('Le fichier « ' + f.name + ' » dépasse ' + taille + ' Mo.', 'الملف « ' + f.name + ' » يتجاوز ' + taille + ' ميغابايت.');
            if (f.size === 0) return m('Le fichier « ' + f.name + ' » est vide.', 'الملف « ' + f.name + ' » فارغ.');
        }
        return null;
    }

    function checkField(field) {
        var list = (field.getAttribute('data-validate') || '').split('|');
        var value = field.value || '';
        var type = (field.type || '').toLowerCase();
        var isRequired = list.indexOf('required') !== -1 || field.required;
        list.forEach(function (r) {
            var p = r.split(':');
            if (p[0] === 'requisSi') {
                var c = p[1].split('=');
                var autre = document.getElementById(c[0]);
                if (autre && autre.value === c[1]) isRequired = true;
            } else if (p[0] === 'requisSiRempli' || p[0] === 'requisSiModifie') {
                (p[1] || '').split(',').forEach(function (id) {
                    var o = document.getElementById(id);
                    if (!o) return;
                    if (p[0] === 'requisSiRempli' && o.value.trim() !== '') isRequired = true;
                    if (p[0] === 'requisSiModifie' && o.value.trim() !== o.defaultValue.trim()) isRequired = true;
                });
            }
        });

        if (type === 'checkbox' || type === 'radio') {
            if (!isRequired) return null;
            var form = field.form;
            var groupe = type === 'radio' && form && field.name ? form.querySelectorAll('input[type="radio"][name="' + CSS.escape(field.name) + '"]') : [field];
            for (var g = 0; g < groupe.length; g++) if (groupe[g].checked) return null;
            return messageNatif(field) || (type === 'radio' ? m('Choisissez une option.', 'اختر خيارًا.') : m('Cochez cette case pour continuer.', 'أشّر على هذه الخانة للمواصلة.'));
        }
        if (type === 'file') {
            var requisAvec = field.getAttribute('data-requis-avec');
            var bouton = field.form && field.form._etBouton;
            if (requisAvec && bouton && bouton.value === requisAvec && (!field.files || !field.files.length)) {
                return field.getAttribute('data-message-requis') || m('Ajoutez au moins un fichier.', 'أضف ملفًا واحدًا على الأقل.');
            }
            if (isRequired && (!field.files || !field.files.length)) return m('Ajoutez un fichier.', 'أضف ملفًا.');
            return controleFichiers(field);
        }
        if (isRequired && value.trim() === '') {
            return field.tagName === 'SELECT' ? m('Choisissez une option dans la liste.', 'اختر خيارًا من القائمة.') : rules.required('');
        }
        if (value.trim() === '') return null;
        for (var i = 0; i < list.length; i++) {
            if (!list[i]) continue;
            var parts = list[i].split(':');
            var rule = rules[parts[0]];
            if (!rule || parts[0] === 'required') continue;
            var error = rule(value, parts[1]);
            if (error) return error;
        }
        if (field.tagName !== 'SELECT' && type !== 'file' && /[<>]/.test(value) && field.getAttribute('data-balises') !== 'ok' && type !== 'password') {
            return rules.sansBalises(value);
        }
        // Longueurs et motif relus ici : le navigateur ne les vérifie pas sur une valeur
        // préremplie, et ignore un pattern qu'il juge mal écrit.
        if (field.minLength > 0 && value.trim().length < field.minLength) return rules.min(value, field.minLength);
        if (field.maxLength > 0 && value.length > field.maxLength) return m('Au maximum ' + field.maxLength + ' caractères.', field.maxLength + ' حرفًا على الأكثر.');
        var motif = field.getAttribute('pattern');
        if (motif && field.tagName === 'INPUT') {
            var re = null;
            try { re = new RegExp('^(?:' + motif + ')$', 'u'); } catch (e1) {
                try { re = new RegExp('^(?:' + motif + ')$'); } catch (e2) { re = null; }
            }
            if (re && !re.test(value)) return field.getAttribute('data-message') || field.title || m("Le format de ce champ n'est pas valide.", 'صيغة هذه الخانة غير صالحة.');
        }
        return messageNatif(field);
    }

    function ancre(field) {
        var type = (field.type || '').toLowerCase();
        if (type === 'radio' || type === 'checkbox') {
            var groupe = field.closest('fieldset, .field, .form-check-group, .radio-group, .choice-group');
            if (groupe) return { el: groupe, dedans: true };
            return { el: field.closest('label') || field, dedans: false };
        }
        return { el: field.closest('.form-floating, .input-group') || field, dedans: false };
    }

    function cible(field) {
        if ((field.type || '').toLowerCase() === 'radio' && field.form && field.name) {
            return field.form.querySelector('input[type="radio"][name="' + CSS.escape(field.name) + '"]') || field;
        }
        return field;
    }

    var compteur = 0;
    function showError(field, message) {
        field = cible(field);
        var a = ancre(field);
        var conteneur = (a.dedans ? a.el : a.el.parentNode) || field.parentNode;
        if (conteneur) conteneur.querySelectorAll('.server-error').forEach(function (el) { el.remove(); });
        var err = field._etErreur;
        if (!message) {
            if (err) err.remove();
            field._etErreur = null;
            field.classList.remove('is-invalid', 'is-invalid-custom');
            field.removeAttribute('aria-invalid');
            return;
        }
        if (!err || !err.isConnected) {
            err = document.createElement(THEME === 'back' ? 'div' : 'p');
            err.id = 'et-erreur-' + (++compteur);
            err.className = THEME === 'back' ? 'invalid-feedback d-block form-feedback-custom invalid-custom js-error' : 'field-error js-error';
            err.setAttribute('role', 'alert');
            if (a.dedans) a.el.appendChild(err); else a.el.insertAdjacentElement('afterend', err);
            field._etErreur = err;
        }
        err.textContent = message;
        field.classList.add('is-invalid');
        if (THEME === 'back') field.classList.add('is-invalid-custom');
        field.setAttribute('aria-invalid', 'true');
        var ids = (field.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
        if (ids.indexOf(err.id) === -1) { ids.push(err.id); field.setAttribute('aria-describedby', ids.join(' ')); }
    }

    function champs(form) {
        var vus = {};
        return Array.prototype.filter.call(form.elements, function (field) {
            if (!field.tagName || ['INPUT', 'SELECT', 'TEXTAREA'].indexOf(field.tagName) === -1) return false;
            if (!estControlable(field)) return false;
            if ((field.type || '').toLowerCase() === 'radio') {
                if (vus[field.name]) return false;
                vus[field.name] = true;
            }
            return true;
        });
    }

    function validateForm(form) {
        var first = null;
        champs(form).forEach(function (field) {
            var error = checkField(field);
            showError(field, error);
            if (error && !first) first = cible(field);
        });
        if (first) {
            first.focus({ preventScroll: true });
            first.scrollIntoView({ block: 'center', behavior: 'smooth' });
        }
        return !first;
    }

    function gere(form) {
        return !form.hasAttribute('data-municipalite-validation') && !form.hasAttribute('data-no-validate') && !form.classList.contains('aslema-saisie');
    }

    function brancher(form) {
        if (form._etBranche || !gere(form)) return;
        form._etBranche = true;
        form.noValidate = true;
        form.addEventListener('click', function (event) {
            var b = event.target && event.target.closest && event.target.closest('button, input[type="submit"]');
            if (b && b.form === form) form._etBouton = b;
        }, true);
        form.addEventListener('submit', function (event) {
            if (event.submitter) form._etBouton = event.submitter;
            if (event.submitter && event.submitter.hasAttribute('formnovalidate')) return;
            if (!validateForm(form)) {
                event.preventDefault();
                event.stopImmediatePropagation();
            }
        }, true);
        var revoir = function (event) {
            var field = event.target;
            if (!field || !field.tagName || ['INPUT', 'SELECT', 'TEXTAREA'].indexOf(field.tagName) === -1 || !estControlable(field)) return;
            var t = cible(field);
            if (event.type === 'focusout' || t.classList.contains('is-invalid') || field.type === 'file' || field.tagName === 'SELECT' || field.type === 'checkbox' || field.type === 'radio') {
                showError(field, checkField(field));
            }
        };
        form.addEventListener('focusout', revoir);
        form.addEventListener('input', revoir);
        form.addEventListener('change', revoir);
    }

    function demarrer() {
        document.querySelectorAll('form').forEach(brancher);
        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!event.defaultPrevented && !window.confirm(form.getAttribute('data-confirm'))) {
                    event.preventDefault();
                }
            });
        });
        new MutationObserver(function () { document.querySelectorAll('form').forEach(brancher); })
            .observe(document.body, { childList: true, subtree: true });
    }

    window.etControleSaisie = { valider: validateForm, champ: checkField, regles: rules };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', demarrer);
    else demarrer();
})();
