import { ApiError } from '../api/client';

/**
 * Shows the server's own message, and the field errors when there are any, so
 * a 409 reads like "Order ORD-2026-0025 already has an invoice." rather than
 * "Something went wrong".
 */
export function ErrorBanner({ error, onRetry }: { error: unknown; onRetry?: () => void }) {
  if (error === null || error === undefined) {
    return null;
  }

  const message = error instanceof Error ? error.message : 'Something went wrong.';
  const fieldErrors = error instanceof ApiError ? Object.entries(error.fieldErrors) : [];

  return (
    <div className="banner banner-error" role="alert">
      <div>
        <strong>{message}</strong>
        {fieldErrors.length > 0 && (
          <ul>
            {fieldErrors.map(([field, messages]) => (
              <li key={field}>
                {field}: {messages.join(' ')}
              </li>
            ))}
          </ul>
        )}
      </div>
      {onRetry !== undefined && (
        <button type="button" className="button button-ghost" onClick={onRetry}>
          Retry
        </button>
      )}
    </div>
  );
}
