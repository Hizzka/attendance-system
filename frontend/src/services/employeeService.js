import axios from 'axios';

const API_URL = '/api/users';

export async function createEmployee(employee) {
  try {
    const response = await axios.post(API_URL, employee);
    return response.data;
  } catch (error) {
    throw error.response?.data || error;
  }
}

export async function getNextEmpNo() {
  try {
    const response = await axios.get('/api/employees/next-emp-no');
    return response.data.next_emp_no;
  } catch (error) {
    throw error.response?.data || error;
  }
}

export async function getAllEmployees() {
  try {
    const response = await axios.get(API_URL);
    return response.data;
  } catch (error) {
    throw error.response?.data || error;
  }
}
