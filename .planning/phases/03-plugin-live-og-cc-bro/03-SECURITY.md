---
phase: 03-plugin-live-og-cc-bro
status: passed
asvs_level: 1
register_authored_at_plan_time: false
threats_open: 0
block_on: high
---
# Sikkerhedskontrol for fase 3

Retrospektiv, lokal STRIDE-gennemgang af Command Center-integrationen (generic-agent workaround). Fire undersøgte risici har implementerede kontroller.

| Risiko | Kontrol og evidens |
| --- | --- |
| Forfalsket eller genbrugt SSO-billet | command-center.php kontrollerer rettighed og nonce og anvender signatur, udløb og tilfældig jti. Livekontrollen registrerede afvisning af en brugt billet. |
| Uautoriseret ændring | niche-deploy.php og deploy-requests.php anvender SGAP_REST::can_manage. cc-pair.php kontrollerer adgang til unpair. |
| Utilsigtet ændring ved preview eller gentaget apply | niche-deploy.php og cc-bridge-contract.php dækker skrivefri preview for et nyt ID og sekventiel gentagelse af en gennemført apply. Samtidige requests lå uden for prøven. |
| Ubegrænset operationshistorik | operations.php validerer ID, begrænser lageret til 100 operationer og håndhæver syv dages levetid ved opslag. |
