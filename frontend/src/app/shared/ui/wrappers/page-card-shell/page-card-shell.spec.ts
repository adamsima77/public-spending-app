import { ComponentFixture, TestBed } from '@angular/core/testing';
import { PageCardShell } from './page-card-shell';

describe('PageCardShell', () => {
  let component: PageCardShell;
  let fixture: ComponentFixture<PageCardShell>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [PageCardShell],
    }).compileComponents();

    fixture = TestBed.createComponent(PageCardShell);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
