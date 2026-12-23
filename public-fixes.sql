-- Restore the originally specified Free quota without changing paid plans.
UPDATE plans SET allowance=5, period='week' WHERE code='free';
