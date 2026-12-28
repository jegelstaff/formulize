---
layout: default
permalink: documentation/deploying_a_website/updating_formulize/
redirect_from:
 - deploying_a_website/updating_formulize/
title: Updating Formulize
---

# Updating Formulize

1. Backup your files and database.

2. Deploy the new files to your website. If you cloned the GitHub repository when installing Formulize, then you can do this:
   ```bash
   # stash any local changes in your site that aren't committed yet
   git stash

   # fetch the release you want to update to, ie: 8.02
   git fetch origin v8.02

   # update the code in your site with that release
   git rebase v8.02

   # restore your local changes
   git stash pop
   ```

   If you use ```git``` on your website, make sure web access to hidden files is blocked. Go to ```https://www.mysite.com/.git/config``` and ```https://www.mysite.com/.github/workflows/e2e-test.yml``` (use your own site's address). You should see a "Not Found" page for both. If either one is accessible, see [blocking web access to .git and other hidden files](/documentation/deploying_a_website/#important-block-web-access-to-git-and-other-hidden-files).

3. Make sure [the folders that need to be writable](../writable_folders) are writable by the web server

4. Login to your website _with a webmaster account_.

5. _If a database and configuration update is required,_ you will be redirected to the admin side where you can click a button to apply the update. __Backup your files and database before applying updates__. If you are _not_ directed automatically to the admin side then there's nothing more to do. If your site uses the Anari theme, the update asks you about switching to Lyris before it runs. See [Switching your site to Lyris](/documentation/switching_to_lyris/).

6. Celebrate a succesful upgrade! 🎉

## If the update stops partway

On a large site, the update can take longer than the web server allows. You see an error about the maximum execution time, or a blank page, and the admin side asks you to update again. Your site is part way through the update. You can carry on from there:

1. Go to `https://www.mysite.com/modules/formulize/admin/ui.php?op=patchDB-only` (use your own site's address). It lists the steps of the update, one for each file.

2. Click the first step, then click **Update Formulize - Database Only** on the page that opens. Wait for it to finish. Do the same for each step in the list, in order. Steps that are already done, or that your site doesn't need, finish straight away.

3. When every step has finished, go to `https://www.mysite.com/modules/formulize/admin/ui.php?op=setDBVersion`. Type the number shown as the **Version required by the code currently installed**, and click **Set Database Version**. Don't type a higher number, or later updates will skip steps your site needs.

4. Go to `https://www.mysite.com/modules/formulize/admin/ui.php?op=patchDB` and click **Update Formulize**. This updates the templates and settings, which the steps alone don't do.

If one step by itself still stops with the same error, ask your hosting provider to allow PHP scripts more time to run (PHP's `max_execution_time` setting), and try that step again.


