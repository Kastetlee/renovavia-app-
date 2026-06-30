#!/bin/sh
cd /app
bin/plausible eval "
  case Plausible.Auth.User.register(%{name: \"Konstantin Emelyanov\", email: \"info@renovavia.ru\", password: \"R3n0vaV1a2026Secure\", password_confirmation: \"R3n0vaV1a2026Secure\"}) do
    {:ok, user} -> IO.puts(\"User created: #{user.email}\")
    {:error, changeset} -> IO.puts(\"Error: #{inspect(changeset.errors)}\")
  end
"
