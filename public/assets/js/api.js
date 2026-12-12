/**
 * Thin fetch wrapper for the NontonYuk API.
 * - attaches the Bearer token automatically
 * - keeps one error shape for every failure
 * - clears the session and reopens the login modal on 401
 */
(function () {
    'use strict';

    var BASE = (window.NY_BASE || '/');
    if (BASE.slice(-1) !== '/') { BASE += '/'; }

    var TOKEN_KEY = 'ny_token';
    var USER_KEY = 'ny_user';

    function token() {
        return window.localStorage.getItem(TOKEN_KEY);
    }

    function user() {
        try {
            return JSON.parse(window.localStorage.getItem(USER_KEY) || 'null');
        } catch (error) {
            return null;
        }
    }

    function setSession(newToken, newUser) {
        window.localStorage.setItem(TOKEN_KEY, newToken);
        window.localStorage.setItem(USER_KEY, JSON.stringify(newUser));
    }

    function clearSession() {
        window.localStorage.removeItem(TOKEN_KEY);
        window.localStorage.removeItem(USER_KEY);
    }

    function ApiError(message, status, errors, payload) {
        this.name = 'ApiError';
        this.message = message;
        this.status = status || 0;
        this.errors = errors || {};
        this.payload = payload || null;
    }
    ApiError.prototype = Object.create(Error.prototype);

    async function request(path, options) {
        var config = options || {};
        var headers = {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        };
        var activeToken = token();

        if (config.body !== undefined && config.body !== null) {
            headers['Content-Type'] = 'application/json';
        }

        if (config.auth !== false && activeToken) {
            headers['Authorization'] = 'Bearer ' + activeToken;
        }

        var response;

        try {
            response = await fetch(BASE + String(path).replace(/^\//, ''), {
                method: config.method || 'GET',
                headers: headers,
                cache: config.cache || 'default',
                body: (config.body === undefined || config.body === null) ? undefined : JSON.stringify(config.body)
            });
        } catch (error) {
            throw new ApiError('Tidak bisa terhubung ke server. Periksa koneksimu lalu coba lagi.', 0);
        }

        var payload = null;

        try {
            payload = await response.json();
        } catch (error) {
            payload = null;
        }

        if (response.status === 401 && config.auth !== false && config.quietAuth !== true) {
            clearSession();

            if (window.NyAuth) {
                window.NyAuth.handleUnauthorized();
            }
        }

        if (!response.ok || !payload || payload.status === false) {
            var message = (payload && payload.message) || 'Terjadi kesalahan. Coba lagi sebentar.';
            throw new ApiError(message, response.status, (payload && payload.errors) || {}, payload);
        }

        return payload.data;
    }

    window.NyApi = {
        BASE: BASE,
        token: token,
        user: user,
        setSession: setSession,
        clearSession: clearSession,
        request: request,
        get: function (path, options) {
            return request(path, Object.assign({}, options, { method: 'GET' }));
        },
        post: function (path, body, options) {
            return request(path, Object.assign({}, options, { method: 'POST', body: body }));
        },
        put: function (path, body, options) {
            return request(path, Object.assign({}, options, { method: 'PUT', body: body }));
        },
        del: function (path, options) {
            return request(path, Object.assign({}, options, { method: 'DELETE' }));
        }
    };
})();
