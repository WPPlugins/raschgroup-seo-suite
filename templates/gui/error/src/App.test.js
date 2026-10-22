import { fireEvent, render, screen, waitFor } from '@testing-library/react';
import { Provider } from 'react-redux';
import App from './App';
import store from './store';

test('renders the local fallback and submits support through WordPress', async () => {
  window.rsosesuGuiData = {
    errors: ['Premium UI is not available.'],
    support: 'https://example.test/wp-json/rsosesu_rest/support',
    supportNonce: 'test-nonce',
  };

  render(
    <Provider store={store}>
      <App />
    </Provider>,
  );

  fireEvent.click(screen.getByRole('button', { name: /open license help/i }));
  expect(screen.getByText('Premium UI is not available.')).toBeInTheDocument();
  expect(screen.getByLabelText('Email')).toBeInTheDocument();

  global.fetch = jest.fn().mockResolvedValue({ status: 200, json: async () => ({ ok: true }) });
  fireEvent.input(screen.getByLabelText('Email'), { target: { value: 'customer@example.test' } });
  fireEvent.input(screen.getByLabelText('Message to admin'), { target: { value: 'Please help with this plugin error.' } });
  fireEvent.click(screen.getByRole('button', { name: 'Send' }));

  await waitFor(() => expect(global.fetch).toHaveBeenCalledTimes(1));
  const [url, options] = global.fetch.mock.calls[0];
  expect(url).toBe('https://example.test/wp-json/rsosesu_rest/support');
  expect(options.headers['X-WP-Nonce']).toBe('test-nonce');
  expect(options.body.get('token')).toBe('test-nonce');
});
