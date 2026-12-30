I am member 6 of 6 in our MedLink group project (PHP + MySQL on XAMPP). Push my part, tranche 6 (Appointments module, 303 files), to GitHub.

Repository: https://github.com/youssef-khemiri/ESPRIT-PI-DEV-2A2-2627-MedLink
Shared branch: integration-finale
My files are in the `files` folder of `tranche-6-rendez-vous` (ask me where I saved it if you cannot find it). The paths inside `files` are the paths from the repository root.

Steps:
1. Check that git is installed and that my GitHub account can push to the repository. Check `git config user.name` and `user.email` are mine.
2. Clone the repository into a new folder (do not reuse an existing project folder).
3. Member 1 must have pushed first. Run `git fetch origin` then `git switch integration-finale`. If the branch does not exist, stop and tell me.
4. Copy everything inside my `files` folder into the repository root.
5. Stage only my files, check `git status` (nothing outside my tranche, no deletions), commit with the message "Ajout du module rendez-vous".
6. `git pull --rebase origin integration-finale` then `git push origin integration-finale`.
7. Then count `git ls-files`: if it shows 919, all six tranches are in. Tell me the number.

Rules: copy the files exactly as they are (do not reformat, fix or delete anything inside them). Never force-push, never touch `main` or anyone else's branch. Never commit `medlink.secrets.php`. If git reports a conflict, a rejected push or a permission error, stop and tell me instead of working around it. Answer me in the language I write to you in.
