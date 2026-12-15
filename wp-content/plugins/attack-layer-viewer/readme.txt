=== ATT&CK Layer Viewer ===
Contributors: github-copilot
Tags: security, mitre, attack, threat intelligence
Requires at least: 5.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: CC0-1.0

Imports MITRE ATT&CK Navigator JSON layers and displays their mapped techniques in a readable WordPress table.

== Description ==

The plugin provides a read-only defensive interface for ATT&CK Navigator layer JSON. It is not a malware loader and does not execute or download any referenced payload.

Use the **Settings > ATT&CK Layer** page to upload or paste a layer, or place `[attack_layer]` on a page or post to render the current layer.

The plugin includes a defensive example for LightSpy (S1185).

== Installation ==

1. Upload the `attack-layer-viewer` directory to `/wp-content/plugins/`.
2. Activate "ATT&CK Layer Viewer" in the WordPress Plugins screen.
3. Open **Settings > ATT&CK Layer**.
4. Use `[attack_layer]` where the table should appear.
