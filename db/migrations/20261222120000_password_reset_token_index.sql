ALTER TABLE password_resets
    ADD KEY password_reset_token_lookup (token);
