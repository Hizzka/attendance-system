import axios from 'axios';

const API_URL = '/api';

export async function login(email, password, remember = false) {
  try {
    const response = await axios.post(`${API_URL}/login`, {
      email,
      password,
      remember
    });
    return response.data;
  } catch (error) {
    throw error.response?.data || error;
  }
}

export async function logout() {
  try {
    const response = await axios.post(`${API_URL}/logout`);
    return response.data;
  } catch (error) {
    throw error.response?.data || error;
  }
}

export async function getCurrentUser() {
  try {
    const response = await axios.get(`${API_URL}/user`);
    return response.data;
  } catch (error) {
    throw error.response?.data || error;
  }
}

export function setAuthToken(token) {
  if (token) {
    axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;
  } else {
    delete axios.defaults.headers.common['Authorization'];
  }
}

export function getStoredUser() {
  const user = localStorage.getItem('user');
  return user ? JSON.parse(user) : null;
}

export function getStoredToken() {
  return localStorage.getItem('token');
}

export function clearAuth() {
  localStorage.removeItem('token');
  localStorage.removeItem('user');
  setAuthToken(null);
}
