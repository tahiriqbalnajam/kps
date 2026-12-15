import '@/bootstrap';
import { ElMessage } from 'element-plus';
import { isLogged, getToken, removeToken } from '@/utils/auth';

// Create axios instance
const service = window.axios.create({
  baseURL: '/api',
  timeout: 10000, // Request timeout
});

// Request intercepter
service.interceptors.request.use(
  config => {
    const token = isLogged();
    if (token) {
      config.headers['Authorization'] = 'Bearer ' + getToken(); // Set JWT token
    }
    return config;
  },
  error => {
    // Do something with request error
    console.log(error); // for debug
    Promise.reject(error);
  }
);

// response pre-processing
service.interceptors.response.use(
  response => {
    // if (response.headers.authorization) {
    //   setLogged(response.headers.authorization);
    //   response.data.token = response.headers.authorization;
    // }

    return response.data;
  },
  error => {
    const status = error.response && error.response.status;
    const code = error.response && error.response.data && error.response.data.code;

    // The server forces disabled accounts out (e.g. a teacher switched to
    // Inactive): drop the token and land on the login page. This runs even if
    // a later request would not have hit an authenticated endpoint.
    if (status === 401 && code === 'ACCOUNT_DISABLED') {
      removeToken();
      ElMessage({
        message: error.response.data.message || 'Your account has been disabled.',
        type: 'error',
        duration: 5 * 1000,
        showClose: true,
      });
      if (window.location.pathname !== '/login') {
        window.location.href = '/login';
      }
      return Promise.reject(error);
    }

    // Skip showing generic error for validation errors (422)
    // Let components handle validation errors specifically
    if (error.response && error.response.status !== 422) {
      let message = error.message;
      if (error.response.data && error.response.data.message) {
        message = error.response.data.message;
      }

      ElMessage({
        message: message,
        type: 'error',
        duration: 5 * 1000,
      });
    }
    
    return Promise.reject(error);
  }
);

export default service;
