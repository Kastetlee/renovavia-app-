#!/bin/bash
cd /var/www/renovavia
sed -i 's|src="logo\.jpg" alt="Логотип RenovaVia"|src="logo-56.png" alt="RenovaVia"|g' \
  account_body.html \
  partnership-email.html \
  pilot-doctor-algo.html \
  pilot-patient-algo.html \
  *.html
echo "Done"
