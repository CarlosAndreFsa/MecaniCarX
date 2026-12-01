const initializeDocumentAddressLookup = () => {
    const form = document.getElementById('main-form');
    const documentInput = document.getElementById('cpf_cnpj');
    const documentFeedback = document.getElementById('supplier-document-feedback')
        || document.getElementById('customer-document-feedback');
    const cepInput = document.getElementById('address_zip_code');
    const cepFeedback = document.getElementById('supplier-cep-feedback')
        || document.getElementById('customer-cep-feedback');

    if (!form || form.dataset.documentAddressLookupInitialized === 'true'
        || !documentInput || !documentFeedback || !cepInput || !cepFeedback) {
        return;
    }
    form.dataset.documentAddressLookupInitialized = 'true';

    const feedbackStyles = {
        neutral: 'text-gray-500 dark:text-gray-400',
        success: 'text-green-700 dark:text-green-400',
        error: 'text-red-600 dark:text-red-400',
        loading: 'text-orange-600 dark:text-orange-400',
    };
    const defaultDocumentFeedback = documentFeedback.id === 'customer-document-feedback'
        ? 'Informe um CPF ou CNPJ válido. CNPJs numéricos podem preencher os dados automaticamente.'
        : 'CNPJs numéricos válidos consultam dados públicos na BrasilAPI.';

    const setFeedback = (element, message, style = 'neutral') => {
        element.className = `text-xs mt-1 ${feedbackStyles[style]}`;
        element.textContent = message;
    };

    const normalizeDocument = (value) => value.replace(/[^a-z\d]/gi, '').toUpperCase();

    const calculateCheckDigit = (base, weights) => {
        const sum = [...base].reduce(
            (total, character, index) => total + (character.charCodeAt(0) - 48) * weights[index],
            0,
        );
        const remainder = sum % 11;

        return remainder < 2 ? 0 : 11 - remainder;
    };

    const isValidCpf = (cpf) => {
        if (!/^\d{11}$/.test(cpf) || /^(\d)\1{10}$/.test(cpf)) {
            return false;
        }

        const firstDigit = calculateCheckDigit(cpf.slice(0, 9), [10, 9, 8, 7, 6, 5, 4, 3, 2]);
        const secondDigit = calculateCheckDigit(cpf.slice(0, 10), [11, 10, 9, 8, 7, 6, 5, 4, 3, 2]);

        return cpf.slice(9) === `${firstDigit}${secondDigit}`;
    };

    const isValidCnpj = (cnpj) => {
        if (!/^[A-Z\d]{12}\d{2}$/.test(cnpj) || /^([A-Z\d])\1{13}$/.test(cnpj)) {
            return false;
        }

        const firstDigit = calculateCheckDigit(cnpj.slice(0, 12), [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]);
        const secondDigit = calculateCheckDigit(
            cnpj.slice(0, 12) + firstDigit,
            [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2],
        );

        return cnpj.slice(12) === `${firstDigit}${secondDigit}`;
    };

    const formatDocument = (value) => {
        const normalized = normalizeDocument(value).slice(0, 14);

        if (normalized.length > 11 || /[A-Z]/.test(normalized)) {
            let formatted = normalized.slice(0, 2);
            if (normalized.length > 2) formatted += `.${normalized.slice(2, 5)}`;
            if (normalized.length > 5) formatted += `.${normalized.slice(5, 8)}`;
            if (normalized.length > 8) formatted += `/${normalized.slice(8, 12)}`;
            if (normalized.length > 12) formatted += `-${normalized.slice(12, 14)}`;

            return formatted;
        }

        const digits = normalized.replace(/\D/g, '');
        let formatted = digits.slice(0, 3);
        if (digits.length > 3) formatted += `.${digits.slice(3, 6)}`;
        if (digits.length > 6) formatted += `.${digits.slice(6, 9)}`;
        if (digits.length > 9) formatted += `-${digits.slice(9, 11)}`;

        return formatted;
    };

    const cursorPositionFor = (formatted, characterCount) => {
        if (characterCount === 0) {
            return 0;
        }

        let counted = 0;
        for (let index = 0; index < formatted.length; index += 1) {
            if (/[A-Z\d]/i.test(formatted[index])) {
                counted += 1;
            }
            if (counted === characterCount) {
                return index + 1;
            }
        }

        return formatted.length;
    };

    const formatCep = (value) => {
        const digits = value.replace(/\D/g, '').slice(0, 8);

        return digits.length > 5 ? `${digits.slice(0, 5)}-${digits.slice(5)}` : digits;
    };

    const field = (id) => document.getElementById(id);
    const firstNonEmptyValue = (...values) => values.find((value) => (
        (typeof value === 'string' || typeof value === 'number') && String(value).trim() !== ''
    ));
    const fillField = (id, ...values) => {
        const input = field(id);
        const value = firstNonEmptyValue(...values);
        if (input && value !== undefined) {
            input.value = String(value).trim();
        }
    };

    let cnpjTimer;
    let cepTimer;
    let cnpjController;
    let cepController;

    const cancelCnpjLookup = () => {
        window.clearTimeout(cnpjTimer);
        cnpjController?.abort();
    };

    const cancelCepLookup = () => {
        window.clearTimeout(cepTimer);
        cepController?.abort();
    };

    const fillAddress = (address) => {
        const nestedAddress = address.address && typeof address.address === 'object' ? address.address : {};
        const street = firstNonEmptyValue(
            address.street,
            address.logradouro,
            address.rua,
            nestedAddress.street,
            nestedAddress.logradouro,
        );
        const number = firstNonEmptyValue(
            address.number,
            address.numero,
            nestedAddress.number,
            nestedAddress.numero,
        );

        fillField('address_street', street);
        fillField('address_number', number);
        fillField('address_complement', address.complement, address.complemento, nestedAddress.complement);
        fillField('address_district', address.neighborhood, address.district, address.bairro, nestedAddress.neighborhood);
        fillField('address_city', address.city, address.municipio, nestedAddress.city);
        fillField('address_state', address.state, address.uf, nestedAddress.state);
        fillField('address_country', 'Brasil');

        const postalCode = firstNonEmptyValue(address.cep, address.zip_code, nestedAddress.cep, nestedAddress.zip_code);
        const cep = postalCode ? String(postalCode).replace(/\D/g, '') : '';
        if (cep.length === 8) {
            cepInput.value = formatCep(cep);
        }

        return { hasStreet: Boolean(street), hasNumber: Boolean(number) };
    };

    const lookupCnpj = async (cnpj) => {
        cancelCnpjLookup();
        cnpjController = new AbortController();
        const controller = cnpjController;
        setFeedback(documentFeedback, 'Consultando dados públicos do CNPJ...', 'loading');

        try {
            const response = await fetch(`https://brasilapi.com.br/api/cnpj/v1/${encodeURIComponent(cnpj)}`, {
                signal: controller.signal,
            });

            if (!response.ok) {
                throw new Error(response.status === 404
                    ? 'CNPJ não encontrado na base consultada.'
                    : 'Não foi possível consultar o CNPJ agora.');
            }

            const responseData = await response.json();
            const company = responseData.data || responseData;
            if (normalizeDocument(documentInput.value) !== cnpj) {
                return;
            }

            fillField('name', company.razao_social || company.name);
            fillField('name_fantasy', company.nome_fantasia || company.name_fantasia);
            fillField('email', company.email);
            fillField('phone', company.ddd_telefone_1 || company.ddd_telefone_2);
            const addressResult = fillAddress(company);
            if (!addressResult.hasStreet || !addressResult.hasNumber) {
                const missingFields = [
                    !addressResult.hasStreet ? 'logradouro' : null,
                    !addressResult.hasNumber ? 'número' : null,
                ].filter(Boolean).join(' e ');
                setFeedback(
                    documentFeedback,
                    `CNPJ encontrado, mas a consulta não retornou ${missingFields}. Confira e preencha esses campos manualmente.`,
                    'neutral',
                );
                return;
            }

            setFeedback(documentFeedback, 'Dados encontrados. Confira as informações antes de salvar.', 'success');
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }

            setFeedback(
                documentFeedback,
                `${error.message || 'Falha de conexão ao consultar o CNPJ.'} Você pode preencher os dados manualmente.`,
                'error',
            );
        }
    };

    const lookupCep = async (cep) => {
        cancelCepLookup();
        cepController = new AbortController();
        const controller = cepController;
        setFeedback(cepFeedback, 'Buscando endereço pelo CEP...', 'loading');

        try {
            const response = await fetch(`https://brasilapi.com.br/api/cep/v1/${encodeURIComponent(cep)}`, {
                signal: controller.signal,
            });

            if (!response.ok) {
                throw new Error(response.status === 404
                    ? 'CEP não encontrado.'
                    : 'Não foi possível consultar o CEP agora.');
            }

            const address = await response.json();
            if (cepInput.value.replace(/\D/g, '') !== cep) {
                return;
            }

            fillAddress(address);
            setFeedback(cepFeedback, 'Endereço preenchido. Confira os dados antes de salvar.', 'success');
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }

            setFeedback(
                cepFeedback,
                `${error.message || 'Falha de conexão ao consultar o CEP.'} Você pode preencher o endereço manualmente.`,
                'error',
            );
        }
    };

    const handleDocumentInput = () => {
        const cursor = documentInput.selectionStart ?? documentInput.value.length;
        const charactersBeforeCursor = normalizeDocument(documentInput.value.slice(0, cursor)).length;
        documentInput.value = formatDocument(documentInput.value);
        const nextCursor = cursorPositionFor(documentInput.value, charactersBeforeCursor);
        documentInput.setSelectionRange(nextCursor, nextCursor);

        cancelCnpjLookup();
        const document = normalizeDocument(documentInput.value);

        if (!document) {
            setFeedback(documentFeedback, defaultDocumentFeedback, 'neutral');
            return;
        }

        const isCnpj = document.length > 11 || /[A-Z]/.test(document);
        if ((!isCnpj && document.length < 11) || (isCnpj && document.length < 14)) {
            setFeedback(
                documentFeedback,
                isCnpj ? 'Digite os 14 caracteres do CNPJ.' : 'Digite os 11 números do CPF.',
                'neutral',
            );
            return;
        }

        const valid = isCnpj ? isValidCnpj(document) : isValidCpf(document);
        if (!valid) {
            setFeedback(documentFeedback, 'CPF ou CNPJ inválido. Confira os números digitados.', 'error');
            return;
        }

        if (!isCnpj) {
            setFeedback(documentFeedback, 'CPF válido.', 'success');
            return;
        }

        if (!/^\d{14}$/.test(document)) {
            setFeedback(
                documentFeedback,
                documentFeedback.id === 'customer-document-feedback'
                    ? 'CNPJ válido. Para buscar os dados automaticamente, informe um CNPJ somente com números.'
                    : 'CNPJ válido. A consulta automática está disponível para CNPJs numéricos; preencha os dados manualmente.',
                'success',
            );
            return;
        }

        window.clearTimeout(cnpjTimer);
        cnpjTimer = window.setTimeout(() => lookupCnpj(document), 500);
    };

    const handleCepInput = () => {
        cepInput.value = formatCep(cepInput.value);
        cancelCepLookup();
        const cep = cepInput.value.replace(/\D/g, '');

        if (cep.length < 8) {
            setFeedback(cepFeedback, 'Digite os 8 números do CEP para buscar o endereço.', 'neutral');
            return;
        }

        cepTimer = window.setTimeout(() => lookupCep(cep), 400);
    };

    documentInput.value = formatDocument(documentInput.value);
    cepInput.value = formatCep(cepInput.value);
    documentInput.addEventListener('input', handleDocumentInput);
    cepInput.addEventListener('input', handleCepInput);
};

document.addEventListener('DOMContentLoaded', initializeDocumentAddressLookup);
document.addEventListener('livewire:navigated', initializeDocumentAddressLookup);
if (document.readyState !== 'loading') {
    initializeDocumentAddressLookup();
}
