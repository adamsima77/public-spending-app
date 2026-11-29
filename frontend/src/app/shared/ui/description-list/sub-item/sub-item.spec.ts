import { ComponentFixture, TestBed } from '@angular/core/testing';
import { SubItem } from './sub-item';

describe('SubItem', () => {
  let component: SubItem;
  let fixture: ComponentFixture<SubItem>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [SubItem],
    }).compileComponents();

    fixture = TestBed.createComponent(SubItem);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
