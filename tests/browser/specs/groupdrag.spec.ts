import { test, expect, divider, dragRow, freshSource, itemRow, layout } from './support';
import type { Locator, Page } from '@playwright/test';

// Whole-group dragging (#10, item 3). Up to 4.x the drag helper CLONED the divider and its items
// and the clones replaced the originals on drop, so everything a clone does not carry was lost
// unless copied over by hand: the jQuery .data() store, live input values (copied index by index
// since 2.4.1), and any state another script kept on the row nodes. Since 5.0.0 the original rows
// are detached for the drag and put back after their divider; the helper only shows a picture.
// These specs mark the original nodes and check that the same nodes, with their data and unsaved
// values, are there after the drag, and that a drag cancelled half-way leaves the grid as it was.
// MultiValue mode with the add-group button: the dividers there are the editable ("enhanced")
// ones, which carry the unsaved-rename input. Seed: Alpha (I1, I2), Beta (I3), none (I4).

const SEEDED = [
    ['Alpha', ['I1', 'I2']],
    ['Beta', ['I3']],
    ['none', ['I4']],
];

/**
 * Mark a row's DOM node with an expando property and a jQuery .data() value. A clone carries
 * neither, so finding both again after a drag proves the original node was moved.
 */
async function markRow(row: Locator, mark: string): Promise<void> {
    await row.evaluate((tr, m) => {
        (tr as any).__ggMark = m;
        (window as any).jQuery(tr).data('ggMark', m);
    }, mark);
}

/** The expando and .data() marks of a row: [expando, data], null where missing. */
async function marksOf(row: Locator): Promise<[string | null, string | null]> {
    return row.evaluate((tr) => [
        (tr as any).__ggMark ?? null,
        (window as any).jQuery(tr).data('ggMark') ?? null,
    ]);
}

test('a whole-group drag moves the original rows: their nodes, jQuery data and unsaved values', async ({ page }) => {
    const { grid } = await freshSource(page, 'mv', 'Group drag identity');
    await markRow(divider(grid, 'Beta'), 'beta-divider');
    await markRow(itemRow(grid, 'I3'), 'i3');

    // An unsaved rename in the dragged divider, and an unsaved value set by script on the item's
    // hidden group input (as a drag in deferred mode does): live values, not attributes.
    await divider(grid, 'Beta').locator('input.group-val').fill('Beta renamed');
    await itemRow(grid, 'I3').locator('input.ss-groupable-hidden-group').evaluate((el: HTMLInputElement) => {
        el.value = 'beta-live';
    });

    // By its key: the name locator reads the input's value attribute, which a typed rename leaves alone
    const beta = grid.locator('tbody tr.groupable-bound[data-group-key="beta"]');
    await dragRow(page, beta, divider(grid, 'Alpha'), 'above');

    expect(await layout(grid)).toEqual([['Beta renamed', ['I3']], ['Alpha', ['I1', 'I2']], ['none', ['I4']]]);
    // One divider per group: nothing left behind, nothing doubled.
    await expect(grid.locator('tbody tr.groupable-bound')).toHaveCount(3);
    await expect(grid.locator('.ui-sortable-helper')).toHaveCount(0);

    expect(await marksOf(beta), 'the divider row is the original node').toEqual(['beta-divider', 'beta-divider']);
    expect(await marksOf(itemRow(grid, 'I3')), 'the item row is the original node').toEqual(['i3', 'i3']);
    expect(await itemRow(grid, 'I3').locator('input.ss-groupable-hidden-group').inputValue()).toBe('beta-live');
});

/** Start dragging a row by its handle, past jQuery UI's start distance, towards a target. */
async function startDrag(page: Page, row: Locator, target: Locator): Promise<void> {
    const handle = row.locator('.col-reorder .handle');
    const from = (await handle.boundingBox())!;
    await page.mouse.move(from.x + from.width / 2, from.y + from.height / 2);
    await page.mouse.down();
    await page.mouse.move(from.x + from.width / 2, from.y + from.height / 2 + 8, { steps: 4 });
    const to = (await target.boundingBox())!;
    await page.mouse.move(from.x + from.width / 2, to.y + to.height * 0.25, { steps: 20 });
}

test('a whole-group drag cancelled half-way leaves every row where it was', async ({ page }) => {
    const { grid } = await freshSource(page, 'mv', 'Group drag cancel');
    await markRow(itemRow(grid, 'I3'), 'i3');

    await startDrag(page, divider(grid, 'Beta'), divider(grid, 'Alpha'));
    // jQuery UI's cancel(), as a script (or a callback returning false) would call it mid-drag.
    await grid.locator('tbody').evaluate((tbody) => (window as any).jQuery(tbody).sortable('cancel'));
    await page.mouse.up();

    await expect.poll(() => layout(grid)).toEqual(SEEDED);
    await expect(grid.locator('tbody tr.groupable-bound')).toHaveCount(3);
    await expect(grid.locator('.ui-sortable-helper')).toHaveCount(0);
    expect(await marksOf(itemRow(grid, 'I3'))).toEqual(['i3', 'i3']);
});
