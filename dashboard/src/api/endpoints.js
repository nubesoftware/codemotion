import client from './client';

export const auth = {
  login: (email, password) => client.post('/auth/login', { email, password }),
  logout: () => client.post('/auth/logout'),
  me: () => client.get('/auth/me'),
};

export const dashboard = {
  stats: () => client.get('/dashboard/stats'),
  trend: () => client.get('/dashboard/trend'),
};

export const users = {
  list: (params) => client.get('/users', { params }),
  get: (id) => client.get(`/users/${id}`),
  block: (id) => client.put(`/users/${id}/block`),
};

export const analyses = {
  list: (params) => client.get('/analyses', { params }),
  get: (id) => client.get(`/analyses/${id}`),
};

export const riskPatterns = {
  list: (params) => client.get('/risk-patterns', { params }),
  get: (id) => client.get(`/risk-patterns/${id}`),
  create: (data) => client.post('/risk-patterns', data),
  update: (id, data) => client.put(`/risk-patterns/${id}`, data),
  delete: (id) => client.delete(`/risk-patterns/${id}`),
};

export const auditLogs = {
  list: (params) => client.get('/audit-logs', { params }),
};

export const specialists = {
  list: () => client.get('/specialists'),
  get: (id) => client.get(`/specialists/${id}`),
  create: (data) => client.post('/specialists', data),
  update: (id, data) => client.put(`/specialists/${id}`, data),
  delete: (id) => client.delete(`/specialists/${id}`),
  verify: (id) => client.put(`/specialists/${id}/verify`),
};

export const consultations = {
  list: (params) => client.get('/consultations', { params }),
};
